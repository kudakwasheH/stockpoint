<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\RegisterSession;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterService
{
    public function __construct(private StockService $stock, private AuditLogger $audit) {}

    public function openSessionFor(User $user): ?RegisterSession
    {
        return RegisterSession::query()->where('open_marker', $user->id)->first();
    }

    public function open(User $user, int $branchId, string $openingFloat): RegisterSession
    {
        return DB::transaction(function () use ($user, $branchId, $openingFloat): RegisterSession {
            $this->stock->lockShop($user->shop_id);

            if ($this->openSessionFor($user) !== null) {
                throw ValidationException::withMessages(['opening_float' => 'You already have an open till.']);
            }

            $session = (new RegisterSession)->forceFill([
                'shop_id' => $user->shop_id,
                'branch_id' => $branchId,
                'user_id' => $user->id,
                'open_marker' => $user->id,
                'status' => 'open',
                'opening_float' => $openingFloat,
                'opened_at' => now(),
            ]);
            $session->save();

            return $session;
        }, 3);
    }

    /** Money a customer pays towards their account. Cash taken at an open till counts towards it. */
    public function receiveAccountPayment(User $actor, Customer $customer, PaymentMethod $method, string $amount, ?string $reference = null): void
    {
        DB::transaction(function () use ($actor, $customer, $method, $amount, $reference): void {
            $this->stock->lockShop($actor->shop_id);
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);

            if (Money::cents($amount) > Money::cents($customer->balance)) {
                throw ValidationException::withMessages(['amount' => 'The payment is more than the customer owes.']);
            }

            (new CustomerPayment)->forceFill([
                'shop_id' => $actor->shop_id,
                'customer_id' => $customer->id,
                'user_id' => $actor->id,
                'register_session_id' => $method === PaymentMethod::Cash ? $this->openSessionFor($actor)?->id : null,
                'method' => $method,
                'amount' => $amount,
                'reference' => $reference,
            ])->save();

            $balance = Money::fromCents(Money::cents($customer->balance) - Money::cents($amount));
            DB::table('customers')->where('id', $customer->id)->update(['balance' => $balance]);

            $this->audit->log('customer.payment', $customer, old: ['balance' => $customer->balance], new: ['balance' => $balance, 'amount' => $amount, 'method' => $method->value],
                description: "Account payment of {$amount} from {$customer->name}", actor: $actor);
        }, 3);
    }

    /** Opening float, plus cash kept from completed sales, plus cash received on customer accounts. */
    public function expectedCash(RegisterSession $session): string
    {
        $sales = DB::table('sale_payments')
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sales.register_session_id', $session->id)
            ->where('sales.status', 'completed')
            ->where('sale_payments.method', PaymentMethod::Cash->value)
            ->sum('sale_payments.amount');

        $accounts = DB::table('customer_payments')
            ->where('register_session_id', $session->id)
            ->where('method', PaymentMethod::Cash->value)
            ->sum('amount');

        return Money::fromCents(Money::cents($session->opening_float) + Money::cents((string) $sales) + Money::cents((string) $accounts));
    }

    /** Blind close: the counted figure is captured first, then compared with the expected cash. */
    public function close(User $actor, RegisterSession $session, string $counted, ?string $notes = null): RegisterSession
    {
        return DB::transaction(function () use ($actor, $session, $counted, $notes): RegisterSession {
            $this->stock->lockShop($session->shop_id);
            $session = RegisterSession::query()->with('user')->lockForUpdate()->findOrFail($session->id);

            if (! $session->isOpen()) {
                throw ValidationException::withMessages(['counted_cash' => 'This till is already closed.']);
            }

            $expected = $this->expectedCash($session);
            $variance = Money::cents($counted) - Money::cents($expected);

            $session->forceFill([
                'status' => 'closed',
                'open_marker' => null,
                'counted_cash' => $counted,
                'expected_cash' => $expected,
                'variance' => Money::fromCents($variance),
                'notes' => $notes,
                'closed_at' => now(),
            ])->save();

            if ($variance !== 0) {
                $direction = $variance < 0 ? 'short' : 'over';

                $this->audit->log('register.variance', $session, new: ['expected' => $expected, 'counted' => $counted, 'variance' => Money::fromCents($variance), 'cashier_id' => $session->user_id],
                    description: "Cash {$direction} by ".Money::fromCents(abs($variance))." on {$session->user->name}'s till", actor: $actor);
            }

            return $session;
        }, 3);
    }
}

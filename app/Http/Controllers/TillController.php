<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\RegisterSession;
use App\Models\User;
use App\Services\RegisterService;
use App\Support\TenantRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TillController extends Controller
{
    public function __construct(private RegisterService $registers) {}

    /** Cashiers with an assigned branch can only open a till there. */
    public static function branchesFor(User $user): Collection
    {
        return Branch::query()
            ->where('is_active', true)
            ->when($user->branch_id && ! $user->can('register.view_all'), fn ($query) => $query->whereKey($user->branch_id))
            ->orderBy('name')
            ->get();
    }

    public function index(Request $request): View
    {
        return view('register.index', [
            'sessions' => RegisterSession::query()
                ->with(['user', 'branch'])
                ->when(! $request->user()->can('register.view_all'), fn ($query) => $query->where('user_id', $request->user()->id))
                ->latest('id')
                ->paginate(25),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', TenantRule::exists('branches')->whereIn('id', self::branchesFor($request->user())->modelKeys())],
            'opening_float' => ['required', 'decimal:0,2', 'min:0', 'max:99999999'],
        ]);

        $this->registers->open($request->user(), (int) $data['branch_id'], $data['opening_float']);

        return redirect()->route('pos.index');
    }

    public function show(Request $request, RegisterSession $registerSession): View
    {
        $this->authorizeAccess($request, $registerSession);

        return view('register.show', [
            'till' => $registerSession->load(['user', 'branch']),
            'salesCount' => $registerSession->sales()->where('status', 'completed')->count(),
        ]);
    }

    public function close(Request $request, RegisterSession $registerSession): RedirectResponse
    {
        $this->authorizeAccess($request, $registerSession);

        $data = $request->validate([
            'counted_cash' => ['required', 'decimal:0,2', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->registers->close($request->user(), $registerSession, $data['counted_cash'], $data['notes'] ?? null);

        return redirect()->route('register.show', $registerSession)->with('status', 'Till closed.');
    }

    private function authorizeAccess(Request $request, RegisterSession $session): void
    {
        abort_unless($session->user_id === $request->user()->id || $request->user()->can('register.view_all'), 404);
    }
}

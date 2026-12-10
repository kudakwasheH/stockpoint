<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffRequest;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\LoginActivity;
use App\Models\RegisterSession;
use App\Models\Sale;
use App\Models\User;
use App\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(private StaffService $staff) {}

    public function index(): View
    {
        return view('staff.index', ['staff' => User::query()->with('branch')->orderBy('name')->paginate(25)]);
    }

    public function create(Request $request): View
    {
        return view('staff.form', ['member' => new User, 'branches' => $this->branches(), 'roles' => $request->user()->role->manageableRoles()]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        [$member, $password] = $this->staff->create($request->user(), $request->validated());

        return $this->showCredentials($member, $password);
    }

    /** The temporary password lives in flash data, so this page can only be seen once. */
    public function credentials(Request $request): View|RedirectResponse
    {
        $credentials = $request->session()->get('credentials');

        return $credentials === null
            ? redirect()->route('staff.index')
            : view('staff.credentials', ['credentials' => $credentials, 'shopCode' => $request->user()->shop->code]);
    }

    public function show(User $user): View
    {
        $since = now()->subDays(29)->startOfDay();
        $sales = Sale::query()->where('user_id', $user->id)->where('created_at', '>=', $since);

        return view('staff.show', [
            'member' => $user->load('branch'),
            'salesCount' => (clone $sales)->where('status', 'completed')->count(),
            'salesTotal' => (clone $sales)->where('status', 'completed')->sum('total'),
            'discountTotal' => (clone $sales)->where('status', 'completed')->sum('discount_total'),
            'voidCount' => (clone $sales)->where('status', 'voided')->count(),
            'logins' => LoginActivity::query()->where('user_id', $user->id)->latest('id')->paginate(10, ['*'], 'logins'),
            'actions' => AuditLog::query()->where('user_id', $user->id)->latest('id')->paginate(10, ['*'], 'actions'),
            'shifts' => RegisterSession::query()->with('branch')->where('user_id', $user->id)->latest('id')->paginate(10, ['*'], 'shifts'),
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorizeManage($request, $user);

        return view('staff.form', ['member' => $user, 'branches' => $this->branches(), 'roles' => $request->user()->role->manageableRoles()]);
    }

    public function update(StaffRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $user->fill($data)->forceFill(['role' => $data['role']])->save();

        return redirect()->route('staff.index')->with('status', 'Staff member updated.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManage($request, $user);
        $this->staff->setActive($request->user(), $user, ! $user->is_active);

        return back()->with('status', $user->is_active ? 'Account reactivated.' : 'Account deactivated.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManage($request, $user);

        return $this->showCredentials($user, $this->staff->resetPassword($request->user(), $user));
    }

    private function showCredentials(User $member, string $password): RedirectResponse
    {
        return redirect()->route('staff.credentials')->with('credentials', ['name' => $member->name, 'username' => $member->username, 'password' => $password]);
    }

    private function authorizeManage(Request $request, User $user): void
    {
        abort_unless($request->user()->canManage($user), 403);
    }

    private function branches()
    {
        return Branch::query()->where('is_active', true)->orderBy('name')->get();
    }
}

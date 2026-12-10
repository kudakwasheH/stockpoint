<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LoginActivity;
use App\Models\User;
use App\Support\TenantRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        return view('audit.index', [
            'logs' => $this->filtered(AuditLog::query(), $request),
            'users' => User::query()->orderBy('name')->get(),
            'events' => AuditLog::query()->distinct()->orderBy('event')->pluck('event'),
        ]);
    }

    public function logins(Request $request): View
    {
        return view('audit.logins', [
            'activities' => $this->filtered(LoginActivity::query(), $request),
            'users' => User::query()->orderBy('name')->get(),
            'events' => ['login', 'logout', 'failed', 'lockout'],
        ]);
    }

    private function filtered(Builder $query, Request $request)
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', TenantRule::exists('users')],
            'event' => ['nullable', 'string', 'max:60'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return $query
            ->with('user')
            ->when($filters['user_id'] ?? null, fn (Builder $inner, $id) => $inner->where('user_id', $id))
            ->when($filters['event'] ?? null, fn (Builder $inner, $event) => $inner->where('event', $event))
            ->when($filters['from'] ?? null, fn (Builder $inner, $date) => $inner->where('created_at', '>=', $date.' 00:00:00'))
            ->when($filters['to'] ?? null, fn (Builder $inner, $date) => $inner->where('created_at', '<=', $date.' 23:59:59'))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();
    }
}

<x-layouts.app title="Login activity">
    <x-audit-filters :users="$users" :events="$events" />
    <x-table :paginator="$activities">
        <thead><tr><th>When</th><th>Username</th><th>Person</th><th>Event</th><th>IP address</th><th>Device</th></tr></thead>
        <tbody>
            @forelse ($activities as $activity)
                <tr>
                    <td class="whitespace-nowrap">{{ $activity->created_at->format('d M Y H:i:s') }}</td>
                    <td>{{ $activity->username }}</td>
                    <td>{{ $activity->user?->name ?? 'Unknown' }}</td>
                    <td><span @class(['badge', 'badge-red' => in_array($activity->event, ['failed', 'lockout']), 'badge-green' => $activity->event === 'login'])>{{ $activity->event }}</span></td>
                    <td>{{ $activity->ip_address }}</td>
                    <td class="max-w-xs truncate" title="{{ $activity->user_agent }}">{{ $activity->user_agent }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No entries.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>

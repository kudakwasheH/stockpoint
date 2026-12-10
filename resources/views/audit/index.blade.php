<x-layouts.app title="Audit trail">
    <x-audit-filters :users="$users" :events="$events" />
    <x-table :paginator="$logs">
        <thead><tr><th>When</th><th>Who</th><th>Event</th><th>Description</th><th>Changes</th><th>IP</th></tr></thead>
        <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="whitespace-nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                    <td>{{ $log->user?->name ?? 'System' }}</td>
                    <td><span class="badge">{{ $log->event }}</span></td>
                    <td>{{ $log->description }}</td>
                    <td>
                        @if ($log->old_values || $log->new_values)
                            <details><summary class="link cursor-pointer">View</summary>
                                <pre class="max-w-md overflow-x-auto text-xs">Before: {{ json_encode($log->old_values, JSON_PRETTY_PRINT) }}
After: {{ json_encode($log->new_values, JSON_PRETTY_PRINT) }}</pre>
                            </details>
                        @endif
                    </td>
                    <td title="{{ $log->user_agent }}">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No entries.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>

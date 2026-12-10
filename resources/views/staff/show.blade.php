<x-layouts.app :title="$member->name">
    @php($shop = auth()->user()->shop)
    <p class="text-sm text-slate-600">{{ $member->role->label() }} · {{ $member->username }} · {{ $member->branch?->name }} · {{ $member->is_active ? 'Active' : 'Deactivated' }}</p>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach (['Sales (30 days)' => $salesCount, 'Sales value' => $shop->money($salesTotal), 'Discounts given' => $shop->money($discountTotal), 'Voided sales' => $voidCount] as $label => $value)
            <div class="card"><p class="text-xs text-slate-500">{{ $label }}</p><p class="text-lg font-semibold">{{ $value }}</p></div>
        @endforeach
    </div>

    <h2 class="font-semibold">Till shifts</h2>
    <x-table :paginator="$shifts">
        <thead><tr><th>Opened</th><th>Closed</th><th>Branch</th><th class="num">Variance</th></tr></thead>
        <tbody>
            @forelse ($shifts as $shift)
                <tr>
                    <td><a class="link" href="{{ route('register.show', $shift) }}">{{ $shift->opened_at->format('d M Y H:i') }}</a></td>
                    <td>{{ $shift->closed_at?->format('d M Y H:i') ?? 'Open' }}</td>
                    <td>{{ $shift->branch->name }}</td>
                    <td @class(['num', 'font-semibold text-red-700' => $shift->variance < 0])>{{ $shift->variance === null ? '—' : $shop->money($shift->variance) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No till shifts yet.</td></tr>
            @endforelse
        </tbody>
    </x-table>

    <div class="grid gap-4 xl:grid-cols-2">
        <section class="space-y-2">
            <h2 class="font-semibold">Actions</h2>
            <x-table :paginator="$actions">
                <thead><tr><th>When</th><th>Event</th><th>Description</th></tr></thead>
                <tbody>
                    @foreach ($actions as $log)
                        <tr><td class="whitespace-nowrap">{{ $log->created_at->format('d M H:i') }}</td><td>{{ $log->event }}</td><td>{{ $log->description }}</td></tr>
                    @endforeach
                </tbody>
            </x-table>
        </section>
        <section class="space-y-2">
            <h2 class="font-semibold">Sign-ins</h2>
            <x-table :paginator="$logins">
                <thead><tr><th>When</th><th>Event</th><th>IP address</th></tr></thead>
                <tbody>
                    @foreach ($logins as $activity)
                        <tr><td class="whitespace-nowrap">{{ $activity->created_at->format('d M H:i') }}</td><td>{{ $activity->event }}</td><td>{{ $activity->ip_address }}</td></tr>
                    @endforeach
                </tbody>
            </x-table>
        </section>
    </div>
</x-layouts.app>

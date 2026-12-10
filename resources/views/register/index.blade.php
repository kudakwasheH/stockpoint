<x-layouts.app title="Till shifts">
    @php($shop = auth()->user()->shop)
    <x-table :paginator="$sessions">
        <thead><tr><th>Opened</th><th>Cashier</th><th>Branch</th><th>Closed</th><th class="num">Float</th><th class="num">Variance</th></tr></thead>
        <tbody>
            @forelse ($sessions as $session)
                <tr>
                    <td><a class="link" href="{{ route('register.show', $session) }}">{{ $session->opened_at->format('d M Y H:i') }}</a></td>
                    <td>{{ $session->user->name }}</td>
                    <td>{{ $session->branch->name }}</td>
                    <td>{{ $session->closed_at?->format('d M H:i') ?? 'Open' }}</td>
                    <td class="num">{{ $shop->money($session->opening_float) }}</td>
                    <td @class(['num', 'font-semibold text-red-700' => $session->variance < 0])>{{ $session->isOpen() ? '—' : $shop->money($session->variance) }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No till shifts yet.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>

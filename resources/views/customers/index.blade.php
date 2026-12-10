<x-layouts.app title="Customers">
    <x-slot:actions><a class="btn" href="{{ route('customers.create') }}">Add customer</a></x-slot:actions>
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input max-w-xs" placeholder="Name or phone"><button class="btn btn-secondary">Search</button></form>
    <x-table :paginator="$customers">
        <thead><tr><th>Name</th><th>Phone</th><th class="num">Owes</th><th class="num">Credit limit</th></tr></thead>
        <tbody>
            @forelse ($customers as $customer)
                <tr>
                    <td><a class="link" href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a></td>
                    <td>{{ $customer->phone }}</td>
                    <td class="num">{{ auth()->user()->shop->money($customer->balance) }}</td>
                    <td class="num">{{ $customer->credit_limit === null ? 'None' : auth()->user()->shop->money($customer->credit_limit) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No customers yet.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>

<x-layouts.app title="Suppliers">
    <x-slot:actions><a class="btn" href="{{ route('suppliers.create') }}">Add supplier</a></x-slot:actions>
    <x-table :paginator="$suppliers">
        <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th class="num">Lead time (days)</th><th class="num">Products</th><th></th></tr></thead>
        <tbody>
            @forelse ($suppliers as $supplier)
                <tr>
                    <td>{{ $supplier->name }}</td><td>{{ $supplier->phone }}</td><td>{{ $supplier->email }}</td>
                    <td class="num">{{ $supplier->lead_time_days }}</td><td class="num">{{ $supplier->products_count }}</td>
                    <td class="text-right whitespace-nowrap">
                        <a class="btn btn-secondary btn-sm" href="{{ route('suppliers.edit', $supplier) }}">Edit</a>
                        <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" class="inline" onsubmit="return confirm('Delete this supplier?')">
                            @csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No suppliers yet.</td></tr>
            @endforelse
        </tbody>
    </x-table>
</x-layouts.app>

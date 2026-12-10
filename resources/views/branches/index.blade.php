<x-layouts.app title="Branches">
    <form method="POST" action="{{ route('branches.store') }}" class="card flex flex-wrap items-end gap-3">
        @csrf
        <x-field label="New branch name" name="name" required />
        <x-field label="Address" name="address" />
        <button class="btn">Add branch</button>
    </form>
    <x-table :paginator="$branches">
        <thead><tr><th>Name</th><th>Address</th><th>Active</th><th></th></tr></thead>
        <tbody>
            @foreach ($branches as $branch)
                <tr>
                    <td><input form="branch-{{ $branch->id }}" name="name" value="{{ $branch->name }}" class="input" required aria-label="Name"></td>
                    <td><input form="branch-{{ $branch->id }}" name="address" value="{{ $branch->address }}" class="input" aria-label="Address"></td>
                    <td><input form="branch-{{ $branch->id }}" type="checkbox" name="is_active" value="1" @checked($branch->is_active) aria-label="Active"></td>
                    <td class="text-right">
                        <form id="branch-{{ $branch->id }}" method="POST" action="{{ route('branches.update', $branch) }}">
                            @csrf @method('PUT')<button class="btn btn-secondary btn-sm">Save</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
</x-layouts.app>

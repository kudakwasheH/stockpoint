<x-layouts.app title="Categories">
    <form method="POST" action="{{ route('categories.store') }}" class="card flex flex-wrap items-end gap-3">
        @csrf
        <x-field label="New category" name="name" required />
        <button class="btn">Add</button>
    </form>
    <x-table :paginator="$categories">
        <thead><tr><th>Name</th><th class="num">Products</th><th></th></tr></thead>
        <tbody>
            @foreach ($categories as $category)
                <tr>
                    <td><input form="category-{{ $category->id }}" name="name" value="{{ $category->name }}" class="input" required aria-label="Name"></td>
                    <td class="num">{{ $category->products_count }}</td>
                    <td class="text-right whitespace-nowrap">
                        <form id="category-{{ $category->id }}" method="POST" action="{{ route('categories.update', $category) }}" class="inline">
                            @csrf @method('PUT')<button class="btn btn-secondary btn-sm">Save</button>
                        </form>
                        <form method="POST" action="{{ route('categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Delete this category?')">
                            @csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
</x-layouts.app>

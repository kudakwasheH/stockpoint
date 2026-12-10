<nav class="flex flex-wrap gap-2 text-sm print:hidden">
    @foreach ([['Levels', 'stock.index', 'stock.view'], ['Ledger', 'stock.movements', 'stock.view'], ['Adjust / damage', 'stock.adjust', 'stock.adjust'], ['Stock take', 'stock.take', 'stock.adjust'], ['Transfer', 'stock.transfer', 'stock.transfer']] as [$label, $route, $permission])
        @can($permission)
            <a href="{{ route($route) }}" @class(['btn btn-sm', 'btn-secondary' => ! request()->routeIs($route)])>{{ $label }}</a>
        @endcan
    @endforeach
</nav>

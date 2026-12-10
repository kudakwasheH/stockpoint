@props(['title' => ''])
@php
    $user = auth()->user();
    $links = [
        ['Dashboard', 'dashboard', 'dashboard.view', 'dashboard'],
        ['Point of sale', 'pos.index', 'pos.use', 'pos.*'],
        ['Sales', 'sales.index', 'sales.view', 'sales.*'],
        ['Till shifts', 'register.index', 'register.use', 'register.*'],
        ['Products', 'products.index', 'products.view', 'products.*'],
        ['Categories', 'categories.index', 'products.manage', 'categories.*'],
        ['Stock', 'stock.index', 'stock.view', 'stock.*'],
        ['Purchase orders', 'purchases.index', 'purchases.view', 'purchases.*'],
        ['Suppliers', 'suppliers.index', 'suppliers.manage', 'suppliers.*'],
        ['Customers', 'customers.index', 'customers.manage', 'customers.*'],
        ['Reports', 'reports.index', 'analytics.view', 'reports.*'],
        ['Staff', 'staff.index', 'staff.view', 'staff.*'],
        ['Branches', 'branches.index', 'branches.manage', 'branches.*'],
        ['Audit trail', 'audit.index', 'audit.view', 'audit.index'],
        ['Login activity', 'audit.logins', 'audit.view', 'audit.logins'],
        ['Getting started', 'welcome', 'shop.manage', 'welcome'],
        ['Shop settings', 'settings.edit', 'shop.manage', 'settings.*'],
    ];
@endphp
<x-layouts.base :title="$title">
    <div x-data="{ open: false }" class="lg:flex">
        <header class="flex items-center justify-between bg-slate-900 px-4 py-3 text-white lg:hidden print:hidden">
            <span class="font-semibold">{{ $user->shop->name }}</span>
            <button type="button" class="btn btn-secondary btn-sm" x-on:click="open = !open" x-bind:aria-expanded="open">Menu</button>
        </header>

        <nav class="hidden w-60 shrink-0 flex-col gap-1 bg-slate-900 p-3 text-sm text-slate-300 lg:sticky lg:top-0 lg:flex lg:h-screen lg:overflow-y-auto print:hidden" x-bind:class="open && '!flex w-full'">
            <div class="mb-3 px-2">
                <p class="truncate text-base font-semibold text-white">{{ $user->shop->name }}</p>
                <p class="text-xs">Shop code <span class="font-mono font-semibold text-white">{{ $user->shop->code }}</span></p>
            </div>
            @foreach ($links as [$label, $route, $permission, $pattern])
                @can($permission)
                    <a href="{{ route($route) }}" @class(['rounded-lg px-3 py-2 hover:bg-slate-800 hover:text-white', 'bg-indigo-600 font-medium text-white' => request()->routeIs($pattern)])>{{ $label }}</a>
                @endcan
            @endforeach
            <div class="mt-auto border-t border-slate-700 px-2 pt-3">
                <p class="truncate text-white">{{ $user->name }}</p>
                <p class="mb-2 text-xs">{{ $user->role->label() }}</p>
                <a href="{{ route('password.change') }}" class="mb-2 block text-xs hover:text-white">Change password</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-secondary btn-sm w-full">Sign out</button>
                </form>
            </div>
        </nav>

        <main class="min-w-0 flex-1 space-y-4 p-4 lg:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
                <h1 class="text-xl font-semibold">{{ $title }}</h1>
                @isset($actions)
                    <div class="flex flex-wrap gap-2">{{ $actions }}</div>
                @endisset
            </div>
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>

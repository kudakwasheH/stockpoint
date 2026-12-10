@props(['title' => ''])
@php
    $user = auth()->user();
    /* group => [label, route, permission, active pattern, icon] */
    $groups = [
        'Sell' => [
            ['Dashboard', 'dashboard', 'dashboard.view', 'dashboard', 'dashboard'],
            ['Point of sale', 'pos.index', 'pos.use', 'pos.*', 'cart'],
            ['Sales', 'sales.index', 'sales.view', 'sales.*', 'receipt'],
            ['Till shifts', 'register.index', 'register.use', 'register.*', 'wallet'],
        ],
        'Inventory' => [
            ['Products', 'products.index', 'products.view', 'products.*', 'box'],
            ['Categories', 'categories.index', 'products.manage', 'categories.*', 'tag'],
            ['Stock', 'stock.index', 'stock.view', 'stock.*', 'layers'],
            ['Purchase orders', 'purchases.index', 'purchases.view', 'purchases.*', 'clipboard'],
            ['Suppliers', 'suppliers.index', 'suppliers.manage', 'suppliers.*', 'truck'],
        ],
        'Business' => [
            ['Customers', 'customers.index', 'customers.manage', 'customers.*', 'users'],
            ['Reports', 'reports.index', 'analytics.view', 'reports.*', 'chart'],
        ],
        'Manage' => [
            ['Staff', 'staff.index', 'staff.view', 'staff.*', 'badge'],
            ['Branches', 'branches.index', 'branches.manage', 'branches.*', 'store'],
            ['Audit trail', 'audit.index', 'audit.view', 'audit.index', 'shield'],
            ['Login activity', 'audit.logins', 'audit.view', 'audit.logins', 'key'],
            ['Getting started', 'welcome', 'shop.manage', 'welcome', 'flag'],
            ['Shop settings', 'settings.edit', 'shop.manage', 'settings.*', 'settings'],
        ],
    ];
    $initials = \Illuminate\Support\Str::of($user->name)->explode(' ')->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('');
@endphp
<x-layouts.base :title="$title">
    <div x-data="{ open: false }" x-on:keydown.escape.window="open = false" class="lg:flex">
        <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-30 bg-ink/50 backdrop-blur-sm lg:hidden" x-on:click="open = false"></div>

        <aside class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col bg-ink text-sm text-slate-300 transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 print:hidden" x-bind:class="open && '!translate-x-0'">
            <div class="px-5 pt-5 pb-3">
                <a href="{{ route('home') }}"><x-logo variant="light" size="sm" /></a>
                <div class="mt-4 rounded-xl bg-white/5 px-3 py-2.5 ring-1 ring-white/10">
                    <p class="truncate font-semibold text-white">{{ $user->shop->name }}</p>
                    <p class="text-xs text-slate-400">Shop code <span class="font-mono font-semibold tracking-wider text-brand-300">{{ $user->shop->code }}</span></p>
                </div>
            </div>
            <nav class="flex-1 space-y-4 overflow-y-auto px-3 pb-4" aria-label="Main">
                @foreach ($groups as $group => $links)
                    @php($allowed = array_filter($links, fn ($link) => $user->can($link[2])))
                    @if ($allowed)
                        <div>
                            <p class="mb-1 px-3 text-[0.65rem] font-semibold tracking-[0.16em] text-slate-500 uppercase">{{ $group }}</p>
                            @foreach ($allowed as [$label, $route, $permission, $pattern, $icon])
                                @php($active = request()->routeIs($pattern))
                                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif @class(['flex items-center gap-3 rounded-lg px-3 py-2 transition', 'bg-white/10 font-semibold text-white' => $active, 'hover:bg-white/5 hover:text-white' => ! $active])>
                                    <x-icon :name="$icon" :class="$active ? 'text-brand-300' : 'text-slate-400'" />{{ $label }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </nav>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200/70 bg-white/85 px-4 py-3 backdrop-blur lg:px-8 print:hidden">
                <button type="button" class="btn btn-secondary btn-sm lg:hidden" x-on:click="open = true" aria-label="Open menu"><x-icon name="menu" class="size-4" /></button>
                <h1 class="min-w-0 flex-1 truncate text-xl font-bold">{{ $title }}</h1>
                @isset($actions)
                    <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
                @endisset
                <div class="relative" x-data="{ menu: false }" x-on:click.outside="menu = false" x-on:keydown.escape="menu = false">
                    <button type="button" class="flex cursor-pointer items-center gap-2 rounded-full py-1 pr-2 pl-1 hover:bg-slate-100" x-on:click="menu = !menu" x-bind:aria-expanded="menu" aria-label="Account menu">
                        <span class="grid size-8 place-items-center rounded-full bg-ink text-xs font-semibold text-white uppercase">{{ $initials }}</span>
                        <x-icon name="chevron" class="size-4 text-slate-400" />
                    </button>
                    <div x-cloak x-show="menu" x-transition class="absolute right-0 mt-2 w-56 rounded-2xl border border-slate-200 bg-white p-2 text-sm shadow-xl">
                        <div class="border-b border-slate-100 px-3 pt-1 pb-2">
                            <p class="truncate font-semibold text-ink">{{ $user->name }}</p>
                            <p class="text-xs text-slate-500">{{ $user->role->label() }}</p>
                        </div>
                        <a href="{{ route('password.change') }}" class="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100"><x-icon name="key" class="size-4" />Change password</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-left hover:bg-slate-100"><x-icon name="logout" class="size-4" />Sign out</button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="mx-auto max-w-[96rem] space-y-5 p-4 lg:p-8">
                <x-flash />
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>

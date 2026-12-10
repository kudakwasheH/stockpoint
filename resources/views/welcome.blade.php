<x-layouts.base title="POS and stock management" class="!bg-white">
    <header class="mx-auto flex max-w-6xl items-center justify-between px-5 py-5">
        <x-logo tagline />
        <a href="{{ route('login') }}" class="btn btn-secondary">Staff sign in</a>
    </header>
    <main class="mx-auto max-w-6xl px-5 pb-16">
        <section class="relative overflow-hidden rounded-3xl bg-ink px-6 py-16 text-center text-white sm:py-24">
            <div class="absolute -top-32 left-1/2 size-[30rem] -translate-x-1/2 rounded-full bg-brand-500/25 blur-3xl"></div>
            <h1 class="relative mx-auto max-w-3xl text-4xl leading-tight font-bold !text-white sm:text-5xl">Run your shop from <span class="text-brand-300">one point</span></h1>
            <p class="relative mx-auto mt-4 max-w-xl text-slate-300">Sell, track stock and see your profit. Register your business, add your staff and make your first sale today.</p>
            <a href="{{ route('register') }}" class="btn relative mt-8 !bg-brand-500 px-7 py-3 text-base !text-ink hover:!bg-brand-300">Create your shop</a>
        </section>
        <section class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ([
                ['cart', 'Point of sale', 'Barcode scanning, split payments including mobile money, and printed receipts.'],
                ['layers', 'Stock control', 'Every movement on record, with purchases, transfers, stock takes and reorder suggestions.'],
                ['chart', 'Analytics', 'Daily profit, best sellers, dead stock and cashier performance across branches.'],
            ] as [$icon, $heading, $text])
                <article class="card">
                    <span class="mb-3 inline-grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$icon" /></span>
                    <h2 class="text-lg font-bold">{{ $heading }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $text }}</p>
                </article>
            @endforeach
        </section>
    </main>
</x-layouts.base>

<x-layouts.app title="Welcome">
    <section class="rounded-2xl bg-ink p-8 text-center text-white">
        <p class="text-sm text-slate-300">Your shop code. Staff need it every time they sign in.</p>
        <p class="my-2 font-mono text-5xl font-bold tracking-[0.3em] text-brand-300">{{ $shop->code }}</p>
    </section>

    @php
        $steps = [
            ['Add your staff', $staffCount > 0, $staffCount.' staff added', route('staff.create'), 'Add staff'],
            ['Add products and opening stock', $productCount > 0, $productCount.' products, '.$stockedCount.' with stock', route('products.create'), 'Add a product'],
            ['Open a till and make a sale', $saleCount > 0, $tillCount.' till shifts, '.$saleCount.' sales', route('pos.index'), 'Open the till'],
        ];
    @endphp
    <ol class="grid gap-4 md:grid-cols-3">
        @foreach ($steps as [$title, $done, $summary, $url, $action])
            <li class="card flex flex-col gap-2">
                <span @class(['badge self-start', 'badge-green' => $done])>{{ $done ? '✓ Done' : 'Step '.$loop->iteration }}</span>
                <h2 class="font-semibold">{{ $title }}</h2>
                <p class="text-sm text-slate-600">{{ $summary }}</p>
                <a href="{{ $url }}" class="btn mt-auto">{{ $action }}</a>
            </li>
        @endforeach
    </ol>
</x-layouts.app>

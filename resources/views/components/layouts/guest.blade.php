@props(['title' => ''])
<x-layouts.base :title="$title" class="!bg-white">
    <div class="grid min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-ink p-12 text-white lg:flex">
            <div class="absolute -top-24 -right-24 size-96 rounded-full bg-brand-500/20 blur-3xl"></div>
            <a href="{{ route('home') }}" class="relative"><x-logo variant="light" tagline /></a>
            <div class="relative space-y-6">
                <h2 class="max-w-md text-4xl leading-tight font-bold !text-white">Know what you sold, and what is left on the shelf.</h2>
                <ul class="space-y-3 text-slate-300">
                    @foreach (['Fast, keyboard-driven point of sale', 'Stock that is traceable to the person who moved it', 'Profit, reorder and cashier reports'] as $point)
                        <li class="flex items-center gap-3"><x-icon name="check" class="text-brand-300" />{{ $point }}</li>
                    @endforeach
                </ul>
            </div>
            <p class="relative text-sm text-slate-400">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </aside>
        <main class="flex flex-col justify-center px-5 py-10">
            <div class="mx-auto w-full max-w-md space-y-5">
                <a href="{{ route('home') }}" class="lg:hidden"><x-logo tagline /></a>
                <h1 class="text-3xl font-bold">{{ $title }}</h1>
                <x-flash />
                {{ $slot }}
            </div>
        </main>
    </div>
</x-layouts.base>

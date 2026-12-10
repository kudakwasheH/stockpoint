@props(['title' => ''])
<x-layouts.base :title="$title">
    <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center gap-4 p-4">
        <a href="{{ route('home') }}" class="text-center text-lg font-semibold text-indigo-700">{{ config('app.name') }}</a>
        <div class="card space-y-4 p-6">
            <h1 class="text-xl font-semibold">{{ $title }}</h1>
            <x-flash />
            {{ $slot }}
        </div>
    </main>
</x-layouts.base>

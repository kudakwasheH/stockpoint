<x-layouts.base title="Retail ERP">
    <main class="mx-auto flex min-h-screen max-w-2xl flex-col items-center justify-center gap-6 p-6 text-center">
        <h1 class="text-3xl font-semibold">Stock, point of sale and analytics for your shop</h1>
        <p class="text-slate-600">Register your business in a minute, add your staff and start selling.</p>
        <div class="flex gap-3">
            <a href="{{ route('register') }}" class="btn">Create a shop</a>
            <a href="{{ route('login') }}" class="btn btn-secondary">Staff sign in</a>
        </div>
    </main>
</x-layouts.base>

<x-layouts.guest title="Sign in">
    <form method="POST" action="{{ route('login') }}" class="space-y-3">
        @csrf
        <x-field label="Shop code" name="shop_code" :value="$shopCode" required maxlength="6" class="font-mono uppercase" :autofocus="! $shopCode" />
        <x-field label="Username" name="username" required autocomplete="username" :autofocus="(bool) $shopCode" />
        <x-field label="Password" name="password" type="password" required autocomplete="current-password" />
        <button class="btn w-full">Sign in</button>
    </form>
    <p class="text-sm">New business? <a class="link" href="{{ route('register') }}">Create a shop</a></p>
</x-layouts.guest>

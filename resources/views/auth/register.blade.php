<x-layouts.guest title="Create your shop">
    <form method="POST" action="{{ route('register') }}" class="space-y-3">
        @csrf
        <x-field label="Shop name" name="shop_name" required autofocus />
        <div class="grid grid-cols-2 gap-3">
            <x-field label="Phone" name="phone" type="tel" autocomplete="tel" placeholder="+263 77 123 4567" required />
            <x-field label="Currency" name="currency" :options="array_combine(config('pos.currencies'), config('pos.currencies'))" value="USD" />
        </div>
        <x-field label="Your name" name="owner_name" required autocomplete="name" />
        <x-field label="Email" name="email" type="email" required autocomplete="email" />
        <x-field label="Username" name="username" required autocomplete="username" />
        <x-field label="Password" name="password" type="password" required autocomplete="new-password" />
        <x-field label="Confirm password" name="password_confirmation" type="password" required autocomplete="new-password" />
        <p class="text-xs text-slate-500">At least 8 characters with upper and lower case letters and a number.</p>
        <button class="btn w-full">Create shop</button>
    </form>
    <p class="text-sm">Already registered? <a class="link" href="{{ route('login') }}">Sign in</a></p>
</x-layouts.guest>

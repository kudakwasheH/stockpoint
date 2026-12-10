<x-layouts.guest title="Change your password">
    @if (auth()->user()->must_change_password)
        <p class="text-sm text-slate-600">You are using a temporary password. Choose your own before continuing.</p>
    @endif
    <form method="POST" action="{{ route('password.update') }}" class="space-y-3">
        @csrf
        @method('PUT')
        <x-field label="Current password" name="current_password" type="password" required autocomplete="current-password" />
        <x-field label="New password" name="password" type="password" required autocomplete="new-password" />
        <x-field label="Confirm new password" name="password_confirmation" type="password" required autocomplete="new-password" />
        <button class="btn w-full">Save password</button>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="link text-sm">Sign out</button>
    </form>
</x-layouts.guest>

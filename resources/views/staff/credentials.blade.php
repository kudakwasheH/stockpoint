<x-layouts.app title="Temporary password">
    <div class="card max-w-md space-y-3">
        <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Write this down or print it now. It will not be shown again.</p>
        <dl class="grid grid-cols-2 gap-2 text-sm">
            <dt class="text-slate-500">Name</dt><dd>{{ $credentials['name'] }}</dd>
            <dt class="text-slate-500">Shop code</dt><dd class="font-mono text-lg font-bold">{{ $shopCode }}</dd>
            <dt class="text-slate-500">Username</dt><dd class="font-mono text-lg font-bold">{{ $credentials['username'] }}</dd>
            <dt class="text-slate-500">Temporary password</dt><dd class="font-mono text-lg font-bold" data-testid="temp-password">{{ $credentials['password'] }}</dd>
        </dl>
        <div class="flex gap-2 print:hidden">
            <button type="button" class="btn btn-secondary" onclick="window.print()">Print</button>
            <a class="btn" href="{{ route('staff.index') }}">Done</a>
        </div>
    </div>
</x-layouts.app>

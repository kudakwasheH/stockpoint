<x-layouts.app title="Open your till">
    <form method="POST" action="{{ route('register.open') }}" class="card max-w-md space-y-3">
        @csrf
        <x-field label="Branch" name="branch_id" :options="$branches->pluck('name', 'id')" :value="auth()->user()->branch_id" />
        <x-field label="Opening float (cash in the drawer)" name="opening_float" type="number" step="0.01" min="0" required autofocus />
        <button class="btn">Open till</button>
    </form>
</x-layouts.app>

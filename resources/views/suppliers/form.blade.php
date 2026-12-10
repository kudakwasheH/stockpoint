<x-layouts.app :title="$supplier->exists ? 'Edit supplier' : 'Add supplier'">
    <form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="card max-w-lg space-y-3">
        @csrf
        @if ($supplier->exists) @method('PUT') @endif
        <x-field label="Name" name="name" :value="$supplier->name" required />
        <x-field label="Phone" name="phone" type="tel" autocomplete="tel" placeholder="+263 77 123 4567" :value="$supplier->phone" />
        <x-field label="Email" name="email" type="email" :value="$supplier->email" />
        <x-field label="Address" name="address" :value="$supplier->address" />
        <x-field label="Lead time (days)" name="lead_time_days" type="number" min="0" :value="$supplier->lead_time_days" required />
        <button class="btn">Save</button>
    </form>
</x-layouts.app>

<x-layouts.app :title="$customer->exists ? 'Edit customer' : 'Add customer'">
    <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="card max-w-lg space-y-3">
        @csrf
        @if ($customer->exists) @method('PUT') @endif
        <x-field label="Name" name="name" :value="$customer->name" required />
        <x-field label="Phone" name="phone" type="tel" autocomplete="tel" placeholder="+263 77 123 4567" :value="$customer->phone" />
        <x-field label="Email" name="email" type="email" :value="$customer->email" />
        <x-field label="Credit limit (blank for no limit)" name="credit_limit" type="number" step="0.01" min="0" :value="$customer->credit_limit" />
        <button class="btn">Save</button>
    </form>
</x-layouts.app>

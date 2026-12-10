<x-layouts.app :title="$member->exists ? 'Edit '.$member->name : 'Add staff'">
    <form method="POST" action="{{ $member->exists ? route('staff.update', $member) : route('staff.store') }}" class="card max-w-lg space-y-3">
        @csrf
        @if ($member->exists) @method('PUT') @endif
        <x-field label="Name" name="name" :value="$member->name" required />
        <x-field label="Username" name="username" :value="$member->username" required />
        <x-field label="Email (optional)" name="email" type="email" :value="$member->email" />
        <x-field label="Phone (optional)" name="phone" type="tel" autocomplete="tel" placeholder="+263 77 123 4567" :value="$member->phone" />
        <x-field label="Role" name="role" :value="$member->role" :options="collect($roles)->mapWithKeys(fn ($role) => [$role->value => $role->label()])" />
        <x-field label="Branch" name="branch_id" :value="$member->branch_id" :options="$branches->pluck('name', 'id')" />
        <button class="btn">{{ $member->exists ? 'Save' : 'Create account' }}</button>
    </form>
</x-layouts.app>

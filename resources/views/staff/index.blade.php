<x-layouts.app title="Staff">
    <x-slot:actions>
        @can('staff.manage')<a class="btn" href="{{ route('staff.create') }}">Add staff</a>@endcan
    </x-slot:actions>
    <x-table :paginator="$staff">
        <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Branch</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
        <tbody>
            @foreach ($staff as $member)
                <tr>
                    <td><a class="link" href="{{ route('staff.show', $member) }}">{{ $member->name }}</a></td>
                    <td>{{ $member->username }}</td>
                    <td>{{ $member->role->label() }}</td>
                    <td>{{ $member->branch?->name }}</td>
                    <td>
                        <span @class(['badge', 'badge-green' => $member->is_active, 'badge-red' => ! $member->is_active])>{{ $member->is_active ? 'Active' : 'Deactivated' }}</span>
                        @if ($member->must_change_password)<span class="badge badge-amber">Temporary password</span>@endif
                    </td>
                    <td>{{ $member->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                    <td class="text-right whitespace-nowrap">
                        @if (auth()->user()->can('staff.manage') && auth()->user()->canManage($member))
                            <a class="btn btn-secondary btn-sm" href="{{ route('staff.edit', $member) }}">Edit</a>
                            <form method="POST" action="{{ route('staff.reset', $member) }}" class="inline" onsubmit="return confirm('Issue a new temporary password?')">
                                @csrf<button class="btn btn-secondary btn-sm">Reset password</button>
                            </form>
                            <form method="POST" action="{{ route('staff.toggle', $member) }}" class="inline">
                                @csrf<button @class(['btn btn-sm', 'btn-danger' => $member->is_active])>{{ $member->is_active ? 'Deactivate' : 'Reactivate' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
</x-layouts.app>

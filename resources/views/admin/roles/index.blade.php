<x-layouts.admin title="Roles">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('admin.roles.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New role</a></x-slot:actions>
    <p class="mb-4 text-sm text-muted">A role decides what a staff member can open and change. Give people their role in <a class="link" href="{{ route('admin.staff.index') }}">Staff</a>.</p>
    <x-admin.table :heads="['Role', 'Can do', 'People', '']" :rows="$roles">
        @foreach ($roles as $role)
            <tr>
                <td class="font-medium whitespace-nowrap">{{ $role->name }}</td>
                <td class="max-w-xl text-sm">@if ($role->isOwner())Everything, including staff and roles. This cannot be changed.@else<ul class="space-y-1">@foreach ($role->granted() as $permission)<li><i class="fa-solid fa-check text-green-700" aria-hidden="true"></i> {{ $permission->label() }}</li>@endforeach</ul>@endif</td>
                <td>{{ $role->users_count }}</td>
                <td>@unless ($role->isOwner())<div class="flex gap-2"><a class="btn btn-outline btn-small" href="{{ route('admin.roles.edit', $role) }}">Edit</a>@if ($role->users_count === 0) <x-admin.delete :action="route('admin.roles.destroy', $role)" question="Delete this role?" /> @endif</div>@endunless</td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>

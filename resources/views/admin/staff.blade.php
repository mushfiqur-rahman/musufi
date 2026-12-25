<x-layouts.admin title="Staff">
    @if (session('invite_link'))
        <div class="mb-6 rounded-lg bg-honey-100 p-4 text-honey-800"><p class="mb-2 text-sm">Send this link to the new staff member yourself. They choose a password with it. It works once, for {{ config('auth.passwords.users.expire') }} minutes, and is not shown again. If they are too late, they press "Forgot your password?" on the sign-in page.</p><div class="flex gap-2"><input id="invite" readonly value="{{ session('invite_link') }}" class="control" aria-label="Link"><button type="button" class="btn btn-honey" data-copy="invite">Copy</button></div></div>
    @endif
    <div class="grid items-start gap-6 xl:grid-cols-[1fr_22rem]">
        <x-admin.table :heads="['Person', 'Role', 'Two-step login', '']" :rows="$staff">
            @foreach ($staff as $s)
                <tr><td><b class="font-medium">{{ $s->name }}</b><br><span class="text-muted">{{ $s->email }}</span></td>
                    @if ($s->is(auth()->user()))
                        <td>{{ $s->staffRole->name }} (you)</td><td><x-badge :tone="$s->two_factor_confirmed_at ? 'green' : 'amber'">{{ $s->two_factor_confirmed_at ? 'On' : 'Off' }}</x-badge></td><td></td>
                    @else
                        <td><form method="post" action="{{ route('admin.staff.update', $s) }}" class="flex gap-2">@csrf @method('put')<select name="role" class="control" aria-label="Role of {{ $s->name }}">@foreach ($roles as $r)<option value="{{ $r->slug }}" @selected($s->role === $r->slug)>{{ $r->name }}</option>@endforeach</select><button class="btn btn-outline btn-small">Save</button></form></td>
                        <td><x-badge :tone="$s->two_factor_confirmed_at ? 'green' : 'amber'">{{ $s->two_factor_confirmed_at ? 'On' : 'Off' }}</x-badge>@if ($s->two_factor_confirmed_at)<div class="mt-2"><x-admin.delete :action="route('admin.staff.two-factor', $s)" question="Reset two-step login for this person? Only do this if they lost their phone." text="Reset" /></div>@endif</td>
                        <td><x-admin.delete :action="route('admin.staff.destroy', $s)" question="Remove this person from staff?" text="Remove" /></td>
                    @endif
                </tr>
            @endforeach
        </x-admin.table>
        <form method="post" action="{{ route('admin.staff.store') }}" class="panel space-y-4">@csrf<h2 class="font-semibold">Add someone</h2><x-input name="name" label="Name" required maxlength="80" /><x-input name="email" type="email" label="Email" required /><x-select name="role" label="Role" :options="$roles->pluck('name', 'slug')" empty="Choose" required /><button class="btn btn-primary">Add to staff</button>
            <p class="border-t border-line pt-4 text-sm text-muted">See or change what each role can do in <a class="link" href="{{ route('admin.roles.index') }}">Roles</a>.</p></form>
    </div>
</x-layouts.admin>

@php $chosen = (array) old('permissions', $role->permissions); @endphp
<x-layouts.admin :title="$role->exists ? 'Edit role: '.$role->name : 'New role'">
    <form method="post" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="panel max-w-2xl space-y-5">
        @csrf @if ($role->exists) @method('put') @endif
        <x-input name="name" label="Name" :value="$role->name" required maxlength="40" />
        <fieldset>
            <legend class="mb-2 text-sm font-medium">People with this role can</legend>
            @foreach (App\Enums\Permission::assignable() as $permission)
                <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="permissions[]" value="{{ $permission->value }}" class="size-5 accent-green-700" @checked(in_array($permission->value, $chosen, true))><span>{{ $permission->label() }}</span></label>
            @endforeach
            @error('permissions.*')<p class="text-sm text-danger">{{ $message }}</p>@enderror
        </fieldset>
        <p class="text-sm text-muted">Every role can open the dashboard. Only the owner can manage staff and roles.</p>
        <div class="flex gap-2"><button class="btn btn-primary">Save role</button><a class="btn btn-outline" href="{{ route('admin.roles.index') }}">Cancel</a></div>
    </form>
</x-layouts.admin>

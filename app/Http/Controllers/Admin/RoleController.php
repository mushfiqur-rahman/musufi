<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Only the owner gets here. A change counts from the staff member's next click. */
class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', ['roles' => Role::query()->withCount('users')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.roles.form', ['role' => (new Role)->forceFill(['slug' => '', 'name' => '', 'permissions' => []])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        return $this->save((new Role)->forceFill(['slug' => Role::newSlug($data['name'])]), $data, 'role.create');
    }

    public function edit(Role $role): View
    {
        abort_if($role->isOwner(), 403);

        return view('admin.roles.form', ['role' => $role]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->isOwner(), 403);

        return $this->save($role, $this->validated($request, $role), 'role.update');
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_if($role->isOwner(), 403);
        if ($role->users()->exists()) {
            return back()->with('error', 'Some staff still have this role. Give them another role first.');
        }
        $role->delete();
        ActivityLog::record('role.delete', $role->name);

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted.');
    }

    /** @return array{name: string, permissions?: list<string>} */
    private function validated(Request $request, ?Role $current = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:40', Rule::unique('roles')->ignore($current)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::enum(Permission::class)->only(Permission::assignable())],
        ]);
    }

    /** @param  array{name: string, permissions?: list<string>}  $data */
    private function save(Role $role, array $data, string $action): RedirectResponse
    {
        $role->fill(['name' => $data['name']])->grant($data['permissions'] ?? [])->save();
        ActivityLog::record($action, $role->name, ['permissions' => $role->permissions]);

        return redirect()->route('admin.roles.index')->with('success', 'Role saved.');
    }
}

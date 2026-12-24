<?php

namespace App\Http\Controllers\Admin;

use App\Actions\InviteStaff;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Services\UserSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('admin.staff', [
            'staff' => User::query()->whereNotNull('role')->with('staffRole')->orderBy('name')->get(),
            'roles' => Role::query()->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, InviteStaff $invite): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique('users')->where(fn ($q) => $q->whereNotNull('role'))],
            'role' => ['required', 'string', Rule::exists('roles', 'slug')],
        ], ['email.unique' => 'This person is already on the staff list.']);

        $link = $invite->handle($data['name'], $data['email'], $data['role']);
        ActivityLog::record('staff.add', $data['email'], ['role' => $data['role']]);

        // Shown once, on the next page only.
        return back()->with('invite_link', $link)->with('success', 'Staff member added.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->guard($request, $user);
        $data = $request->validate(['role' => ['required', 'string', Rule::exists('roles', 'slug')]]);
        $user->forceFill(['role' => $data['role']])->save();
        ActivityLog::record('staff.role', $user->email, ['role' => $data['role']]);

        return back()->with('success', 'Role changed.');
    }

    /** Takes the role away. The person keeps an ordinary customer account. */
    public function destroy(Request $request, User $user, UserSessions $sessions): RedirectResponse
    {
        $this->guard($request, $user);
        $user->forceFill(['role' => null])->save();
        $sessions->end($user);
        ActivityLog::record('staff.remove', $user->email);

        return back()->with('success', 'Removed from staff and signed out everywhere.');
    }

    /** For a lost phone. */
    public function resetTwoFactor(Request $request, User $user, UserSessions $sessions): RedirectResponse
    {
        $this->guard($request, $user);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        $sessions->end($user);
        ActivityLog::record('staff.two_factor_reset', $user->email);

        return back()->with('success', 'Two-step login reset. They must set it up again to open the admin.');
    }

    /** Owners cannot change themselves here, so there is always one owner left. */
    private function guard(Request $request, User $user): void
    {
        abort_unless($user->isStaff(), 404);
        abort_if($user->is($request->user()), 403, 'You cannot change your own staff access.');
    }
}

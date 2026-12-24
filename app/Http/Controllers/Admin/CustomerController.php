<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\UserSessions;
use App\Support\Digits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Customers only. Staff accounts are managed by the owner in StaffController. */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:80']]);
        $sales = fn ($q) => $q->whereNotIn('status', OrderStatus::lost());

        return view('admin.customers.index', [
            'customers' => User::query()->whereNull('role')
                ->withCount('orders')->withSum(['orders as spent' => $sales], 'total')->withMax('orders', 'created_at')
                ->when($filters['q'] ?? null, function ($q, $v) {
                    $like = '%'.addcslashes(Digits::toLatin(trim($v)), '%_\\').'%';
                    $q->where(fn ($s) => $s->whereLike('name', $like)->orWhereLike('email', $like)->orWhereLike('phone', $like));
                })
                ->latest()->paginate(25)->withQueryString(),
        ]);
    }

    public function show(User $customer): View
    {
        abort_if($customer->isStaff(), 404);

        return view('admin.customers.show', [
            'customer' => $customer->load('addresses'),
            'orders' => $customer->orders()->latest()->paginate(15),
            'activity' => ActivityLog::query()->where('user_id', $customer->id)->latest('id')->limit(15)->get(),
        ]);
    }

    public function update(Request $request, User $customer, UserSessions $sessions): RedirectResponse
    {
        abort_if($customer->isStaff(), 404);
        $data = $request->validate(['admin_notes' => ['nullable', 'string', 'max:2000'], 'blocked' => ['required', 'boolean']]);
        $wasBlocked = $customer->isBlocked();

        $customer->forceFill([
            'admin_notes' => $data['admin_notes'],
            'blocked_at' => $data['blocked'] ? ($customer->blocked_at ?? now()) : null,
        ])->save();
        if ($customer->isBlocked()) {
            $sessions->end($customer);
        }
        if ($wasBlocked !== $customer->isBlocked()) {
            ActivityLog::record($customer->isBlocked() ? 'customer.block' : 'customer.unblock', $customer->signInName());
        }

        return back()->with('success', 'Customer saved.');
    }
}

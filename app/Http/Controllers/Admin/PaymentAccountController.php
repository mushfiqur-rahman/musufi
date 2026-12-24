<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Service;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PaymentAccount;
use App\Services\Connections;
use App\Services\PaymentOptions;
use App\Services\ShopSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** All ways to pay in one place, and the ones the owner adds by hand. */
class PaymentAccountController extends Controller
{
    public function index(ShopSettings $settings, Connections $connections, PaymentOptions $options): View
    {
        return view('admin.payment-accounts.index', [
            'accounts' => PaymentAccount::query()->orderBy('sort')->orderBy('id')->get(),
            'companies' => array_filter(Service::cases(), fn (Service $s) => $s->gateway() !== null),
            'settings' => $settings, 'connections' => $connections, 'options' => $options,
        ]);
    }

    public function create(): View
    {
        return view('admin.payment-accounts.form', ['account' => new PaymentAccount(['is_active' => true, 'sort' => 0])]);
    }

    public function store(Request $request, PaymentOptions $options): RedirectResponse
    {
        return $this->save($request, new PaymentAccount, $options);
    }

    public function edit(PaymentAccount $account): View
    {
        return view('admin.payment-accounts.form', compact('account'));
    }

    public function update(Request $request, PaymentAccount $account, PaymentOptions $options): RedirectResponse
    {
        return $this->save($request, $account, $options);
    }

    public function destroy(PaymentAccount $account, PaymentOptions $options): RedirectResponse
    {
        $this->change($options, fn () => $account->delete());
        ActivityLog::record('payment_account.delete', $account->name);

        return back()->with('success', 'Payment method deleted.');
    }

    private function save(Request $request, PaymentAccount $account, PaymentOptions $options): RedirectResponse
    {
        $account->fill($request->validate([
            'name' => ['required', 'string', 'max:40'],
            'number' => ['required', 'string', 'max:60'],
            'details' => ['nullable', 'string', 'max:300'],
            'is_active' => ['required', 'boolean'],
            'sort' => ['required', 'integer', 'between:0,9999'],
        ]));
        $this->change($options, fn () => $account->save());
        ActivityLog::record('payment_account.save', $account->name, ['number' => $account->number, 'on' => $account->is_active]);

        return redirect()->route('admin.payment-accounts.index')->with('success', 'Payment method saved.');
    }

    /** Undoes the change when it would leave the shop without a way to pay. */
    private function change(PaymentOptions $options, callable $change): void
    {
        DB::transaction(function () use ($options, $change) {
            $change();
            if ($options->withoutCompany() === []) {
                throw ValidationException::withMessages(['is_active' => 'Switch on cash on delivery, bKash or Nagad in Settings first. Otherwise nobody can order.']);
            }
        });
    }
}

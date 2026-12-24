<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Models\Address;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AddressController extends Controller
{
    private const MAX = 10;

    public function index(Request $request): View
    {
        return view('account.addresses.index', ['addresses' => $request->user()->addresses]);
    }

    public function create(Geo $geo): View
    {
        return view('account.addresses.form', ['address' => null, 'geo' => $geo]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->addresses()->count() >= self::MAX) {
            return back()->withInput()->with('error', __('You can save up to :count addresses.', ['count' => num(self::MAX)]));
        }
        $this->save($user, $user->addresses()->make(), $request);

        return redirect()->route('account.addresses.index')->with('success', __('Address saved'));
    }

    public function edit(Request $request, int $address, Geo $geo): View
    {
        return view('account.addresses.form', ['address' => $request->user()->addresses()->findOrFail($address), 'geo' => $geo]);
    }

    public function update(AddressRequest $request, int $address): RedirectResponse
    {
        $this->save($request->user(), $request->user()->addresses()->findOrFail($address), $request);

        return redirect()->route('account.addresses.index')->with('success', __('Address saved'));
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $request->user()->addresses()->findOrFail($address)->delete();

        return back()->with('success', __('Address deleted'));
    }

    private function save(User $user, Address $address, AddressRequest $request): void
    {
        DB::transaction(function () use ($user, $address, $request) {
            if ($request->boolean('is_default')) {
                $user->addresses()->toBase()->update(['is_default' => false]);
            }
            $address->fill(['is_default' => $request->boolean('is_default')] + $request->validated())->save();
        });
    }
}

<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Rules\BangladeshiMobile;
use App\Support\Digits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Order tracking without an account. The number and the phone must both match,
 * and one message covers every miss, so nobody can test which orders exist.
 */
class TrackingController extends Controller
{
    public function create(): View
    {
        return view('store.track', ['order' => null]);
    }

    public function show(Request $request): View|RedirectResponse
    {
        $request->merge(['phone' => Digits::phone(is_string($request->input('phone')) ? $request->input('phone') : null)]);
        $data = $request->validate([
            'number' => ['required', 'string', 'max:20'],
            'phone' => ['required', new BangladeshiMobile],
        ]);
        $order = Order::query()->with(['items', 'events'])
            ->where('number', mb_strtoupper(trim($data['number'])))->where('phone', $data['phone'])->first();

        return $order
            ? view('store.track', compact('order'))
            : redirect()->route('track')->withInput()->withErrors(['number' => __('No order matches this number and phone. Check both and try again.')]);
    }
}

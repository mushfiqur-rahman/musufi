<?php

namespace App\Http\Controllers\Account;

use App\Enums\ReturnReason;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\ReturnRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReturnRequestController extends Controller
{
    public function __invoke(Request $request, Order $order): RedirectResponse
    {
        $order->load('returnRequest');
        Gate::authorize('requestReturn', $order);
        $data = $request->validate([
            'reason' => ['required', Rule::enum(ReturnReason::class)],
            'details' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $return = new ReturnRequest($data);
        $return->order()->associate($order);
        $return->user()->associate($request->user());
        $return->save();
        ActivityLog::record('return.request', $order->number);

        return back()->with('success', __('We have your return request and will call you.'));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\CourierHistory;
use Illuminate\Http\RedirectResponse;
use Throwable;

class CourierCheckController extends Controller
{
    public function __invoke(Order $order, CourierHistory $history): RedirectResponse
    {
        abort_unless($history->isReady(), 404);
        try {
            $history->check($order->phone);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'BD Courier gave no answer. The reason is in Connections.');
        }
        ActivityLog::record('order.courier_check', $order->number);

        return back()->with('success', 'Customer checked.');
    }
}

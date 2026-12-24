<?php

namespace App\Http\Controllers\Admin;

use App\Actions\PlaceOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ManualOrderRequest;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Services\OrderMailer;
use App\Services\PaymentOptions;
use App\Support\Geo;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ManualOrderController extends Controller
{
    public function create(Geo $geo): View
    {
        return view('admin.orders.create', [
            'geo' => $geo,
            'products' => Product::query()->visible()->with('activeVariants')->orderBy('sort')->get(),
            'sources' => ManualOrderRequest::SOURCES,
            'methods' => app(PaymentOptions::class)->forStaff(),
        ]);
    }

    public function store(ManualOrderRequest $request, PlaceOrder $placeOrder, OrderMailer $mailer): RedirectResponse
    {
        $order = $placeOrder->handle($request->quantities(), $request->details());
        ActivityLog::record('order.create', $order->number, ['source' => $order->source]);
        $mailer->thankCustomer($order, config('app.locale'));

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order created.');
    }
}

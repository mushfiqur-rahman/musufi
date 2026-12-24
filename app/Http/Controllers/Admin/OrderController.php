<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeOrderStatus;
use App\Actions\ConfirmOnlinePayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BlockedPhone;
use App\Models\CourierCheck;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CourierHistory;
use App\Services\Reports;
use App\Services\ShopSettings;
use App\Support\Csv;
use App\Support\Digits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class OrderController extends Controller
{
    public const COURIERS = ['Steadfast', 'Pathao', 'RedX', 'Sundarban', 'SA Paribahan', 'Own delivery'];

    public function index(Request $request, Reports $reports): View
    {
        $orders = $this->filtered($request)->with('items')->latest()->paginate(25)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'checks' => CourierCheck::query()->whereIn('phone', $orders->pluck('phone')->unique())->get()->keyBy('phone'),
            'counts' => $reports->statusCounts(),
        ]);
    }

    public function show(Order $order, Reports $reports, CourierHistory $couriers): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items', 'events.user', 'returnRequest', 'user', 'payments']),
            'history' => $reports->phoneHistory($order->phone, $order),
            'blocked' => BlockedPhone::has($order->phone),
            // Orders close together from one phone are often sent twice by mistake.
            'duplicates' => Order::query()->where('phone', $order->phone)->whereKeyNot($order->id)
                ->whereBetween('created_at', [$order->created_at->copy()->subDay(), $order->created_at->copy()->addDay()])->get(),
            'sameNetwork' => $order->ip_network === null ? 0 : Order::query()->where('ip_network', $order->ip_network)->whereKeyNot($order->id)
                ->whereBetween('created_at', [$order->created_at->copy()->subDay(), $order->created_at->copy()->addDay()])->count(),
            'couriers' => self::COURIERS,
            'check' => CourierCheck::query()->where('phone', $order->phone)->first(),
            'canCheck' => $couriers->isReady(),
        ]);
    }

    public function status(Request $request, Order $order, ChangeOrderStatus $change): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
            'restock' => ['sometimes', 'boolean'],
        ]);
        $to = OrderStatus::from($data['status']);
        $from = $order->status;
        $change->handle($order, $to, $data['note'] ?? null, $request->boolean('restock'));
        ActivityLog::record('order.status', $order->number, ['from' => $from->value, 'to' => $to->value]);

        return back()->with('success', "Order moved to \"{$to->label()}\".");
    }

    public function payment(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'payment_status' => ['required', Rule::enum(PaymentStatus::class)],
            'paid_amount' => ['required', 'integer', 'min:0', 'max:'.$order->total],
            'refund_amount' => ['required', 'integer', 'min:0', 'lte:paid_amount'],
            'payment_ref' => ['nullable', 'string', 'max:60'],
        ]);
        if ($order->payment_method->value !== $data['payment_method']) {
            $order->payment_name = null;
        }
        $order->update($data);
        ActivityLog::record('order.payment', $order->number, $data);

        return back()->with('success', 'Payment saved.');
    }

    /** For a customer who says they paid while the order still shows "Unpaid". */
    public function checkPayment(Order $order, ConfirmOnlinePayment $confirm): RedirectResponse
    {
        try {
            $paid = $order->payments()->whereNull('paid_at')->get()->map(fn (Payment $p) => $confirm->handle($p))->contains(true);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'The payment company gave no answer. Please try again later.');
        }

        return back()->with($paid ? 'success' : 'error', $paid ? 'The payment company confirms the payment.' : 'The payment company has no new payment for this order.');
    }

    public function shipping(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'courier' => ['nullable', 'string', 'max:40'],
            'tracking_no' => ['nullable', 'string', 'max:60'],
            'courier_cost' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $order->update($data);
        ActivityLog::record('order.shipping', $order->number, ['courier' => $data['courier'] ?? null, 'tracking_no' => $data['tracking_no'] ?? null]);

        return back()->with('success', 'Shipping saved.');
    }

    /** Invoices for the ticked orders, one per printed page. */
    public function invoices(Request $request, ShopSettings $settings): View
    {
        $data = $request->validate(['orders' => ['required', 'array', 'max:50'], 'orders.*' => ['string', 'max:20']]);

        return view('invoice', [
            'orders' => Order::query()->with('items')->whereIn('number', $data['orders'])->get(),
            'settings' => $settings,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with('items')->orderBy('id');
        ActivityLog::record('order.export', null, ['orders' => $query->count()]);

        $rows = $query->lazy()->map(fn (Order $o) => [
            $o->number, $o->created_at->format('Y-m-d H:i'), $o->status->label(), $o->name, $o->phone, $o->address,
            $o->items->map(fn ($i) => "{$i->product_name} {$i->variant_label} x {$i->qty}")->implode('; '),
            $o->subtotal, $o->delivery_fee, $o->discount, $o->total, $o->paymentLabel(), $o->payment_status->label(),
            $o->amountDue(), $o->courier, $o->tracking_no,
        ]);

        return Csv::download('orders-'.now()->format('Y-m-d').'.csv', [
            'Order', 'Date', 'Status', 'Name', 'Phone', 'Address', 'Items', 'Subtotal', 'Delivery', 'Discount', 'Total',
            'Payment', 'Payment status', 'To collect', 'Courier', 'Tracking',
        ], $rows);
    }

    private function filtered(Request $request): Builder
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'payment' => ['nullable', Rule::enum(PaymentStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return Order::query()
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['payment'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->when($filters['q'] ?? null, function ($q, $v) {
                $like = '%'.addcslashes(Digits::toLatin(trim($v)), '%_\\').'%';
                $q->where(fn ($s) => $s->whereLike('number', $like)->orWhereLike('phone', $like)
                    ->orWhereLike('name', $like)->orWhereLike('tracking_no', $like)->orWhereLike('email', $like)->orWhere('ip', trim($v)));
            });
    }
}

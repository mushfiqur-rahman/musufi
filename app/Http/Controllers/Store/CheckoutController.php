<?php

namespace App\Http\Controllers\Store;

use App\Actions\PlaceOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\AdTracking;
use App\Services\Cart;
use App\Services\CartLine;
use App\Services\Coupons;
use App\Services\CourierHistory;
use App\Services\OrderLimits;
use App\Services\OrderMailer;
use App\Services\PaymentOptions;
use App\Services\ShopSettings;
use App\Support\Digits;
use App\Support\Geo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private readonly Cart $cart, private readonly ShopSettings $settings) {}

    public function create(Request $request, Geo $geo, AdTracking $ads): View|RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart');
        }
        $ads->reportCheckout($request, $this->cart);
        $addresses = $request->user()?->addresses ?? collect();

        return view('store.checkout', [
            'cart' => $this->cart,
            'settings' => $this->settings,
            'geo' => $geo,
            'addresses' => $addresses,
            'start' => $addresses->first(),
            'methods' => app(PaymentOptions::class)->all(),
        ]);
    }

    /** Totals for the summary box. The same rules run again in PlaceOrder. */
    public function quote(Request $request, Coupons $coupons): JsonResponse
    {
        $data = $request->validate([
            'district_id' => ['nullable', 'integer'],
            'coupon' => ['nullable', 'string', 'max:30'],
        ]);
        $subtotal = $this->cart->subtotal();
        $district = (int) ($data['district_id'] ?? 0);
        $zone = $district ? Geo::zone($district) : null;
        $fee = $zone ? $this->settings->deliveryFee($zone, $subtotal) : null;
        $tooFar = $zone ? $this->cart->lines()->first(fn (CartLine $l) => ! $l->variant->product->reach->covers($zone)) : null;
        $result = filled($data['coupon'] ?? null)
            ? $coupons->check($data['coupon'], $subtotal, $fee ?? 0, null, $request->user()?->id)
            : null;

        return response()->json([
            'subtotal' => taka($subtotal),
            'delivery' => $fee === null ? null : ($fee === 0 ? __('Free') : taka($fee)),
            'discount' => $result?->accepted() ? '-'.taka($result->discount) : null,
            'coupon_error' => $result?->error,
            'area_error' => $tooFar ? __(':name cannot be sent to this district. Please take it out of your cart or choose another address.', ['name' => $tooFar->variant->product->localName()]) : null,
            'total' => taka($subtotal + ($fee ?? 0) - ($result?->discount ?? 0)),
        ]);
    }

    public function store(CheckoutRequest $request, PlaceOrder $placeOrder, OrderLimits $limits, OrderMailer $mailer, CourierHistory $couriers, AdTracking $ads): RedirectResponse
    {
        if ($request->looksAutomated()) {
            ActivityLog::record('order.refused', null, ['reason' => 'bot']);

            return redirect()->route('home');
        }
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart');
        }
        $details = $request->details();
        $quantities = $this->cart->lines()->mapWithKeys(fn (CartLine $l) => [$l->variant->id => $l->qty])->all();

        $order = $limits->oneAtATime($details->ip, function () use ($limits, $placeOrder, $quantities, $details) {
            if ($reason = $limits->reasonToRefuse($details->phone, $details->ip)) {
                $this->refuse($details->phone, $reason);
            }

            return $placeOrder->handle($quantities, $details);
        });
        $this->cart->clear();
        $request->session()->put('last_order', $order->id);

        ActivityLog::record('order.place', $order->number, ['total' => $order->total]);
        $mailer->thankCustomer($order, app()->getLocale());
        $mailer->tellShop($order);
        $couriers->checkLater($order->phone);
        $ads->orderMoved($order);

        // The page itself opens the payment company's page. The content policy does not let a form lead to another website.
        return redirect()->route('checkout.received')->with('pay_now', $order->payment_method->isOnline());
    }

    /** Only the browser that placed the order can open this page. */
    public function received(Request $request, PaymentOptions $options): View|RedirectResponse
    {
        $order = Order::query()->with('items')->find($request->session()->get('last_order'));

        return $order ? view('store.order-received', ['order' => $order, 'canPay' => $order->canBePaidOnline() && $options->isOffered($order->payment_method->service())]) : redirect()->route('home');
    }

    /** A real customer can still order by phone, and a fraudster does not learn which rule stopped them. */
    private function refuse(string $phone, string $reason): never
    {
        ActivityLog::record('order.refused', $phone, ['reason' => $reason]);

        $shop = $this->settings->phone();

        throw ValidationException::withMessages(['phone' => $shop
            ? __('We cannot take this order online. Please call us on :phone.', ['phone' => num(Digits::phone($shop))])
            : __('We cannot take this order online. Please contact us.')]);
    }
}

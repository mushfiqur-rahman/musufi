<?php

namespace App\Http\Controllers\Store;

use App\Actions\ConfirmOnlinePayment;
use App\Actions\StartOnlinePayment;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/** Sends a customer to the payment company and takes them back. */
class PaymentController extends Controller
{
    public function start(Request $request, Order $order, PaymentOptions $options, StartOnlinePayment $start): RedirectResponse
    {
        abort_unless($this->isTheirs($request, $order), 404);
        if (! $order->canBePaidOnline() || ! $options->isOffered($order->payment_method->service())) {
            return $this->toOrder($request, $order);
        }
        try {
            $url = $start->handle($order);
        } catch (Throwable $e) {
            report($e);

            return $this->toOrder($request, $order)->with('error', __('Online payment did not open. Your order is safe. Please try again, or pay when we call you.'));
        }

        return $url === null ? $this->toOrder($request, $order)->with('success', __('We have your payment. Thank you!')) : redirect()->away($url);
    }

    /** Anyone can open this address, so it only makes us ask the payment company. */
    public function back(Request $request, Payment $payment, ConfirmOnlinePayment $confirm): RedirectResponse
    {
        $paid = rescue(fn () => $confirm->handle($payment), false);

        return $this->toOrder($request, $payment->order)->with(...$paid
            ? ['success', __('We have your payment. Thank you!')]
            : ['error', __('We have not received a payment yet. If money left your account, please call us before you pay again.')]);
    }

    /**
     * Some companies send the customer back with a form post from their own website.
     * Browsers leave our cookies out of that, so the session would be lost. This runs
     * without a session and opens the same address in the normal way.
     */
    public function posted(string $payment): RedirectResponse
    {
        return new RedirectResponse(route('pay.return', $payment), 303);
    }

    /** The payment company's server calls this, and most repeat it until they get a 200. */
    public function notify(Request $request, ConfirmOnlinePayment $confirm): JsonResponse
    {
        // Each company has its own word for our number. Nothing else in the message is used.
        $number = collect($request->only(['invoice_number', 'tran_id', 'mer_txnid', 'order_id']))->first(fn ($v) => is_string($v) && $v !== '');
        $payment = $number === null ? null : Payment::query()->where('invoice', $number)->orWhere('gateway_ref', $number)->first();
        abort_if($payment === null, 404);

        return rescue(fn () => $confirm->handle($payment), false)
            ? response()->json(['status' => 'success'])
            : response()->json(['status' => 'not confirmed'], 409);
    }

    private function isTheirs(Request $request, Order $order): bool
    {
        return $request->session()->get('last_order') === $order->id
            || ($order->user_id !== null && $order->user_id === $request->user()?->id);
    }

    private function toOrder(Request $request, Order $order): RedirectResponse
    {
        return match (true) {
            $request->session()->get('last_order') === $order->id => redirect()->route('checkout.received'),
            $this->isTheirs($request, $order) => redirect()->route('account.orders.show', $order),
            default => redirect()->route('track'),
        };
    }
}

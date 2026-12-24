<x-layouts.account :title="__('Order :number', ['number' => $order->number])">
    <div class="mb-4 flex flex-wrap gap-2">
        @if ($order->canBePaidOnline() && app(App\Services\PaymentOptions::class)->isOffered($order->payment_method->service()))<a class="btn btn-primary btn-small" href="{{ route('pay.start', $order) }}"><i class="fa-solid fa-lock" aria-hidden="true"></i>{{ __('Pay now') }}</a>@endif
        <a class="btn btn-outline btn-small" href="{{ route('account.orders.invoice', $order) }}" target="_blank"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i>{{ __('Invoice') }}</a>
        <form method="post" action="{{ route('account.orders.reorder', $order) }}">@csrf<button class="btn btn-outline btn-small"><i class="fa-solid fa-rotate" aria-hidden="true"></i>{{ __('Order again') }}</button></form>
        @if ($order->canBeCancelledByCustomer())
            <form method="post" action="{{ route('account.orders.cancel', $order) }}" data-confirm="{{ __('Cancel this order?') }}">@csrf<button class="btn btn-danger btn-small"><i class="fa-solid fa-ban" aria-hidden="true"></i>{{ __('Cancel order') }}</button></form>
        @endif
    </div>
    <div class="grid items-start gap-4 xl:grid-cols-2">
        <section class="panel">
            <x-order-timeline :$order />
            @if ($order->tracking_no)<p class="mt-4 rounded-lg bg-green-50 p-3 text-sm">{{ __('Courier') }}: {{ $order->courier }}. {{ __('Tracking number') }}: <b>{{ $order->tracking_no }}</b></p>@endif
        </section>
        <div class="space-y-4">
            <section class="panel"><x-order-items :$order /><p class="mt-3 text-sm text-muted">{{ $order->paymentLabel() }}, {{ $order->payment_status->label() }}</p></section>
            <section class="panel"><h2 class="mb-1 font-semibold">{{ __('Deliver to') }}</h2><p>{{ $order->name }}, {{ num($order->phone) }}</p><p class="text-muted">{{ $order->address }}</p></section>
            @if ($order->returnRequest)
                <section class="panel">
                    <h2 class="mb-2 flex items-center justify-between font-semibold">{{ __('Return request') }}<x-badge :tone="$order->returnRequest->status->tone()">{{ $order->returnRequest->status->label() }}</x-badge></h2>
                    <p>{{ $order->returnRequest->reason->label() }}</p><p class="text-muted">{{ $order->returnRequest->details }}</p>
                    @if ($order->returnRequest->admin_note)<p class="mt-2 rounded-lg bg-green-50 p-3 text-sm">{{ $order->returnRequest->admin_note }}</p>@endif
                </section>
            @elseif ($order->canRequestReturn())
                <details class="panel" @if ($errors->any()) open @endif>
                    <summary class="font-semibold">{{ __('Something wrong? Ask for a return or refund') }}</summary>
                    <form method="post" action="{{ route('account.orders.return', $order) }}" class="mt-4 space-y-4">
                        @csrf
                        <x-select name="reason" :label="__('What happened?')" :options="collect($reasons)->mapWithKeys(fn ($r) => [$r->value => $r->label()])" required />
                        <x-textarea name="details" :label="__('Tell us more')" required minlength="10" maxlength="1000" />
                        <button class="btn btn-primary">{{ __('Send request') }}</button>
                    </form>
                </details>
            @endif
        </div>
    </div>
</x-layouts.account>

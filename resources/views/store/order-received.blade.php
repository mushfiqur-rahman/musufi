<x-layouts.store :title="__('Order received')" noindex>
    <div class="wrap max-w-2xl pt-8">
        <div class="panel text-center">
            <i class="fa-solid fa-circle-check text-5xl text-green-700" aria-hidden="true"></i>
            <h1 class="mt-4 text-2xl">{{ __('We have your order') }}</h1>
            <p class="mt-2">{{ __('We will call :phone soon to confirm it.', ['phone' => num($order->phone)]) }}</p>
            <p class="mt-4 text-sm text-muted">{{ __('Order number') }}</p>
            <p class="text-2xl font-bold tracking-wide">{{ $order->number }}</p>
            <p class="mt-1 text-sm text-muted">{{ __('Keep this number. You need it and your phone number to track the order.') }}</p>
        </div>
        @if ($canPay)
            <div class="panel mt-4 text-center">
                <p>{{ __('To pay online now: :amount', ['amount' => taka($order->amountDue())]) }}</p>
                <a class="btn btn-primary mt-3 w-full text-lg sm:w-auto sm:px-12" href="{{ route('pay.start', $order) }}" @if (session('pay_now')) data-pay-now @endif><i class="fa-solid fa-lock" aria-hidden="true"></i>{{ __('Pay now') }}</a>
                <p class="mt-2 text-sm text-muted">{{ session('pay_now') ? __('Taking you to :company...', ['company' => $order->payment_method->company()]) : __('You pay on the page of :company.', ['company' => $order->payment_method->company()]) }}</p>
            </div>
        @elseif ($order->payment_status === App\Enums\PaymentStatus::Paid)
            <p class="panel mt-4 text-center font-medium text-green-800"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ __('Paid: :amount', ['amount' => taka($order->paid_amount)]) }}</p>
        @endif
        <div class="panel mt-4"><x-order-items :$order /></div>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a class="btn btn-primary" href="{{ route('track') }}">{{ __('Track order') }}</a>
            <a class="btn btn-outline" href="{{ route('products.index') }}">{{ __('Keep shopping') }}</a>
        </div>
    </div>
</x-layouts.store>

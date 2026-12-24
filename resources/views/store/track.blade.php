<x-layouts.store :title="__('Track order')" :description="__('See where your order is with its number and your phone number.')">
    <div class="wrap max-w-2xl pt-4">
        <h1 class="mb-2 text-2xl">{{ __('Track order') }}</h1>
        <p class="mb-6 text-muted">{{ __('Enter your order number and the mobile number you ordered with.') }}</p>
        <form method="post" action="{{ route('track.show') }}" class="panel grid items-start gap-4 sm:grid-cols-2">
            @csrf
            <x-input name="number" :label="__('Order number')" :value="$order?->number" required maxlength="20" autocomplete="off" placeholder="MU261223XXXXXX" />
            <x-input name="phone" type="tel" :label="__('Mobile number')" :value="$order?->phone" required placeholder="01XXXXXXXXX" />
            <button class="btn btn-primary sm:col-span-2">{{ __('Show my order') }}</button>
        </form>
        @if ($order)
            <div class="panel mt-6">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-2"><h2 class="text-lg">{{ $order->number }}</h2><x-badge :tone="$order->status->tone()" :icon="$order->status->icon()">{{ $order->status->label() }}</x-badge></div>
                <x-order-timeline :$order />
                @if ($order->tracking_no)<p class="mt-4 rounded-lg bg-green-50 p-3 text-sm">{{ __('Courier') }}: {{ $order->courier }}. {{ __('Tracking number') }}: <b>{{ $order->tracking_no }}</b></p>@endif
            </div>
            <div class="panel mt-4"><x-order-items :$order /></div>
        @endif
    </div>
</x-layouts.store>

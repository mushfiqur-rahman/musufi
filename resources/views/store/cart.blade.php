<x-layouts.store :title="__('Your cart')" noindex>
    <div class="wrap pt-4">
        <h1 class="mb-6 text-2xl">{{ __('Your cart') }}</h1>
        <div class="panel" data-cart-lines>@include('store.partials.cart-lines')</div>
        @unless ($cart->isEmpty())
            <div class="panel mt-4 space-y-4">
                <p class="flex justify-between text-lg font-semibold"><span>{{ __('Subtotal') }}</span><span data-cart-subtotal>{{ taka($cart->subtotal()) }}</span></p>
                <p class="text-sm text-muted">{{ __('The delivery charge is added at checkout.') }}</p>
                <a href="{{ route('checkout') }}" class="btn btn-primary w-full">{{ __('Go to checkout') }}</a>
            </div>
        @endunless
    </div>
</x-layouts.store>

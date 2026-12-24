@forelse ($orders as $order)
    <a href="{{ route('account.orders.show', $order) }}" class="panel mb-3 flex flex-wrap items-center justify-between gap-x-6 gap-y-2 hover:border-green-700">
        <span><b class="block font-semibold">{{ $order->number }}</b><span class="text-sm text-muted">{{ num($order->created_at->translatedFormat('j F Y')) }}</span></span>
        <span class="order-last w-full truncate text-sm text-muted sm:order-none sm:w-auto sm:max-w-xs sm:grow">{{ $order->items->pluck('product_name')->implode(', ') }}</span>
        <x-badge :tone="$order->status->tone()" :icon="$order->status->icon()">{{ $order->status->label() }}</x-badge>
        <b class="font-semibold">{{ taka($order->total) }}</b>
    </a>
@empty
    <div class="panel py-12 text-center"><p class="mb-4">{{ __('You have not ordered anything yet.') }}</p><a class="btn btn-primary" href="{{ route('products.index') }}">{{ __('See all products') }}</a></div>
@endforelse

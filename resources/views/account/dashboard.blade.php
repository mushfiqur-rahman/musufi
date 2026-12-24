<x-layouts.account :title="__('Overview')">
    <dl class="mb-8 grid grid-cols-3 gap-3">
        @foreach ([[route('account.orders.index'), __('All orders'), $totalOrders], [route('account.orders.index'), __('On the way or being packed'), $openOrders], [route('account.wishlist'), __('In your wishlist'), $wishCount]] as [$url, $text, $n])
            <a href="{{ $url }}" class="panel flex flex-col-reverse justify-end hover:border-green-700"><dt class="text-sm text-muted">{{ $text }}</dt><dd class="text-3xl font-semibold text-green-800">{{ num($n) }}</dd></a>
        @endforeach
    </dl>
    <h2 class="mb-3 text-lg">{{ __('Latest orders') }}</h2>
    @include('account.partials.order-list', ['orders' => $recent])
</x-layouts.account>

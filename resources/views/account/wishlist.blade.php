<x-layouts.account :title="__('Wishlist')">
    @if ($products->isEmpty())
        <div class="panel py-12 text-center"><p class="mb-4">{{ __('Tap the heart on a product to keep it here.') }}</p><a class="btn btn-primary" href="{{ route('products.index') }}">{{ __('See all products') }}</a></div>
    @else
        <x-product-grid :$products class="lg:grid-cols-3" />
    @endif
</x-layouts.account>

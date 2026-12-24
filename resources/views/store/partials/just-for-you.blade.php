{{-- One part of the "Just for you" grid. load-more.js puts the next part where the button was. --}}
@foreach ($products as $product)<x-product-card :$product />@endforeach
@if ($products->hasMorePages())
    <p class="col-span-full mt-4 text-center"><a href="{{ route('products.index') }}" data-load-more="{{ $products->nextPageUrl() }}" class="btn btn-outline rounded-full px-10">{{ __('Load more') }}</a></p>
@endif

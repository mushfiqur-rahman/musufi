@props(['product'])
{{-- The picture on the left, the name, price and buttons beside it. For the top selling products. --}}
@php $variant = $product->mainVariant(); @endphp
<article class="relative grid h-full grid-cols-[2fr_3fr] items-center gap-4 sm:gap-6">
    <a href="{{ route('products.show', $product) }}" class="block" tabindex="-1" aria-hidden="true">
        <x-product-picture :$product class="aspect-square max-h-72 w-full rounded-2xl" />
    </a>
    {{-- Only products that customers really bought carry this. --}}
    @if (($product->getAttributes()['sold'] ?? 0) > 0)<span class="tag absolute top-2 left-2 bg-honey-400 text-ink">{{ __('Best selling') }}</span>@endif
    <div class="min-w-0 py-4">
        <h3 class="font-medium sm:text-xl"><a href="{{ route('products.show', $product) }}" class="hover:text-green-800">{{ $product->localName() }}</a></h3>
        @if ($product->short)<p class="text-muted">{{ $product->short }}</p>@endif
        <p class="mt-1 flex flex-wrap items-baseline gap-x-3">
            <span class="text-xl font-bold text-gur-700">{{ taka($variant->price) }}</span><span class="text-sm text-muted">{{ $variant->localLabel() }}</span>
            @if ($variant->amountOff())<s class="text-muted">{{ taka($variant->compare_at) }}</s>@endif
        </p>
        @if ($variant->amountOff())<span class="tag mt-1 rounded-full bg-honey-400 px-2.5 text-ink">{{ __('Save :amount', ['amount' => taka($variant->amountOff())]) }}</span>@endif
        <form method="post" action="{{ route('cart.store') }}" data-cart-form class="mt-4 flex flex-wrap gap-2">
            @csrf
            <input type="hidden" name="variant_id" value="{{ $variant->id }}">
            @if ($variant->inStock())
                <button class="btn btn-outline grow px-3 sm:grow-0 sm:px-5"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>{{ __('Add to cart') }}</button>
                <button name="buy_now" value="1" class="btn btn-primary grow px-3 sm:grow-0 sm:px-5"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>{{ __('Buy now') }}</button>
            @else
                <button class="btn btn-outline" disabled>{{ __('Out of stock') }}</button>
            @endif
        </form>
    </div>
</article>

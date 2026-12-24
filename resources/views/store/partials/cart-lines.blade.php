@forelse ($cart->lines() as $line)
    <div class="flex gap-3 border-b border-line py-3 first:pt-0">
        <a href="{{ route('products.show', $line->variant->product) }}" class="shrink-0"><x-product-picture :product="$line->variant->product" class="size-20 rounded-lg" /></a>
        <div class="min-w-0 grow">
            <p class="font-medium"><a href="{{ route('products.show', $line->variant->product) }}">{{ $line->variant->product->localName() }}</a></p>
            <p class="text-sm text-muted">{{ $line->variant->localLabel() }}, {{ taka($line->variant->price) }}</p>
            <div class="mt-2 flex items-center justify-between">
                <form method="post" action="{{ route('cart.update', $line->variant) }}" data-cart-form class="flex items-center rounded-lg border border-line">
                    @csrf @method('patch')
                    <button name="qty" value="{{ $line->qty - 1 }}" class="size-9" aria-label="{{ __('One less') }}"><i class="fa-solid fa-minus text-xs" aria-hidden="true"></i></button>
                    <span class="min-w-8 text-center">{{ num($line->qty) }}</span>
                    <button name="qty" value="{{ $line->qty + 1 }}" class="size-9 disabled:opacity-30" @disabled($line->qty >= $line->variant->maxQty()) aria-label="{{ __('One more') }}"><i class="fa-solid fa-plus text-xs" aria-hidden="true"></i></button>
                </form>
                <p class="font-semibold">{{ taka($line->total()) }}</p>
                <form method="post" action="{{ route('cart.destroy', $line->variant->id) }}" data-cart-form>
                    @csrf @method('delete')
                    <button class="size-9 text-muted hover:text-danger" aria-label="{{ __('Remove :name', ['name' => $line->variant->product->localName()]) }}"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button>
                </form>
            </div>
        </div>
    </div>
@empty
    <div class="py-12 text-center">
        <i class="fa-solid fa-basket-shopping text-4xl text-green-100" aria-hidden="true"></i>
        <p class="mt-3 mb-4">{{ __('Your cart is empty.') }}</p>
        <a href="{{ route('products.index') }}" class="btn btn-primary">{{ __('See all products') }}</a>
    </div>
@endforelse

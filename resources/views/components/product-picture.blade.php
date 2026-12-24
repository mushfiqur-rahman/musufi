{{-- plain: on the counter, where the drawing stands on the shelf without a ground of its own. --}}
@props(['product', 'eager' => false, 'plain' => false])
@if ($image = $product->images->first())
    <img src="{{ $image->url() }}" alt="{{ $image->alt ?: $product->localName() }}" loading="{{ $eager ? 'eager' : 'lazy' }}" {{ $attributes->class(['object-cover', 'rounded-t-xl' => $plain]) }}>
@else
    <x-art :name="$product->art ?? 'jar'" {{ $attributes->class(['bg-green-50 p-4' => ! $plain]) }} />
@endif

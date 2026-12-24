@props(['products'])
<div {{ $attributes->class('grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4') }}>
    @foreach ($products as $product)<x-product-card :$product />@endforeach
</div>

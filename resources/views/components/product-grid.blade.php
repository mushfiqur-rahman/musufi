@props(['products'])
<div {{ $attributes->class('grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-4 sm:gap-y-10 md:grid-cols-3 lg:grid-cols-4') }}>
    @foreach ($products as $product)<x-product-card :$product />@endforeach
</div>

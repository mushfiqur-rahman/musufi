@props(['products', 'labelledby'])
@php
    // A short row fills the width instead of leaving a hole at the end.
    $wide = count($products) <= 4 ? '' : 'xl:w-[calc((100%-4rem)/5)] min-[1800px]:w-[calc((100%-5rem)/6)]';
@endphp
{{-- One sliding row of product cards. The dots appear when there is more to see. --}}
<div data-slider>
    <ul class="slider gap-3 sm:gap-4" tabindex="0" aria-labelledby="{{ $labelledby }}">
        @foreach ($products as $product)
            <li class="w-[46%] sm:w-[calc((100%-2rem)/3)] lg:w-[calc((100%-3rem)/4)] {{ $wide }}"><x-product-card :$product /></li>
        @endforeach
    </ul>
    <x-slider-dots class="mt-5 justify-center" />
</div>

{{-- The top of the page: the main banners slide, the side banner stands beside them, and the products marked "Show first" are on the counter below. --}}
@php
    $slides = $heroBanners->isNotEmpty() ? $heroBanners : collect([new App\Models\Banner(['title' => $settings->title(), 'subtitle' => $settings->description(), 'art' => 'rosogolla'])]);
@endphp
<div @class(['wrap grid grid-cols-1 gap-4 pt-4 lg:gap-6 lg:pt-6', 'lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]' => $sideBanner])>
    {{-- The height follows the width of the screen, so a picture keeps its shape. --}}
    <section class="relative h-64 sm:h-80 lg:h-[clamp(19rem,24vw,30rem)]" data-slider data-auto="7000" aria-roledescription="carousel" aria-label="{{ __('Offers') }}">
        <div class="slider h-full rounded-xl">
            @foreach ($slides as $banner)
                <div class="h-full w-full" role="group" aria-roledescription="slide" aria-label="{{ num($loop->iteration) }} / {{ num($loop->count) }}">@include('store.partials.slide', ['tag' => $loop->first ? 'h1' : 'h2', 'ground' => ['bg-honey-200', 'bg-green-200', 'bg-gur-100'][$loop->index % 3]])</div>
            @endforeach
        </div>
        @if ($slides->count() > 1)
            <div class="absolute right-3 bottom-3 flex items-center rounded-full bg-white/90 pl-1 lg:right-auto lg:left-4">
                <x-slider-dots />
                <button type="button" class="grid size-8 place-items-center rounded-full text-xs text-green-800 hover:bg-green-50" data-pause aria-pressed="false" aria-label="{{ __('Stop the slides') }}"><i class="fa-solid fa-pause" aria-hidden="true"></i></button>
            </div>
        @endif
    </section>
    @if ($sideBanner)<div class="h-72 sm:h-80 lg:h-auto">@include('store.partials.slide', ['banner' => $sideBanner, 'side' => true, 'ground' => 'bg-green-900 text-white'])</div>@endif
</div>
@if ($counter->isNotEmpty())
    <section class="wrap pt-10 lg:pt-12" aria-labelledby="counter">
        <h2 id="counter" class="mb-5 text-2xl sm:text-3xl">{{ __('On our counter today') }}</h2>
        <div class="counter-glass">
            <ul class="slider" tabindex="0" aria-labelledby="counter">
                @foreach ($counter as $product)
                    @php $variant = $product->mainVariant(); @endphp
                    <li class="flex min-w-40 flex-1 lg:min-w-36">
                        <a href="{{ route('products.show', $product) }}" class="group flex w-full flex-col text-center focus-visible:-outline-offset-4">
                            <span class="block px-3 pt-6 sm:pt-10"><x-product-picture :$product eager plain class="mx-auto aspect-square w-full max-w-56 transition-transform duration-200 group-hover:-translate-y-2" /></span>
                            <span class="flex grow flex-col items-center gap-2 bg-green-800 px-2 pt-3 pb-4 text-white">
                                <span class="font-semibold group-hover:underline">{{ $product->localName() }}</span>
                                <span class="price-card mt-auto">{{ taka($variant->price) }} <span class="font-normal">{{ $variant->localLabel() }}</span></span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="counter-shelf h-3" aria-hidden="true"></div>
    </section>
@endif

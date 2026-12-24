{{-- The top of the page: banners with a picture slide, the first one without gives the headline, and the products marked "Show first" stand on the counter. --}}
@php
    [$pictures, $drawn] = $heroBanners->partition(fn ($b) => $b->imageUrl() !== null);
    $lead = $drawn->first();
@endphp
@if ($pictures->isNotEmpty() || $sideBanner)
    <section @class(['wrap grid gap-4 pt-4 lg:gap-6 lg:pt-6', 'lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]' => $pictures->isNotEmpty() && $sideBanner]) aria-label="{{ __('Offers') }}">
        @if ($pictures->isNotEmpty())
            <div class="relative" data-slider>
                <div class="slider h-60 rounded-2xl sm:h-80 xl:h-[28rem]">
                    @foreach ($pictures as $banner)<div class="h-full w-full">@include('store.partials.banner', ['eager' => $loop->first])</div>@endforeach
                </div>
                <x-slider-dots class="absolute bottom-3 left-4 rounded-full bg-white/80 px-1" />
            </div>
        @endif
        @if ($sideBanner)<div class="h-60 sm:h-80 lg:h-auto">@include('store.partials.banner', ['banner' => $sideBanner])</div>@endif
    </section>
@endif
<section class="wrap pt-8 lg:pt-12">
    <div class="grid items-end gap-x-12 gap-y-5 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]">
        <h1 class="max-w-[18ch] text-4xl leading-[1.25] font-bold text-green-800 sm:text-5xl sm:leading-[1.25] 2xl:text-6xl 2xl:leading-[1.25]">{{ $lead?->title ?? $settings->title() }}</h1>
        <div>
            <p class="max-w-[52ch] text-lg leading-relaxed">{{ $lead?->subtitle ?? $settings->description() }}</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a class="btn btn-primary px-7 text-lg" href="{{ $lead?->url ? url($lead->url) : route('products.index') }}">{{ $lead?->button_text ?: __('See all products') }}</a>
                @if ($settings->get('contact.whatsapp'))<a class="btn btn-outline px-6 text-lg" href="{{ $settings->whatsappUrl() }}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i>{{ __('Order on WhatsApp') }}</a>@elseif ($settings->phone())<a class="btn btn-outline px-6 text-lg" href="tel:{{ $settings->phone() }}"><i class="fa-solid fa-phone" aria-hidden="true"></i>{{ num($settings->phone()) }}</a>@endif
            </div>
        </div>
    </div>
    @if ($counter->isNotEmpty())
        <div class="counter-glass mt-8 lg:mt-10">
            <ul class="slider" tabindex="0" aria-label="{{ __('On our counter today') }}">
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
    @endif
</section>

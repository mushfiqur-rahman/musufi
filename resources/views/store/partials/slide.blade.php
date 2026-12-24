{{-- A banner at the top of the home page: a picture that fills it, or text beside a drawing on a flat colour. In the side banner the drawing stands below the text. --}}
@php [$side, $tag] = [$side ?? false, $tag ?? 'h2']; @endphp
<a href="{{ $banner->url ? url($banner->url) : route('products.index') }}" class="group relative block h-full w-full overflow-hidden rounded-xl focus-visible:-outline-offset-4 {{ $ground }}">
    @if ($banner->imageUrl())
        <{{ $tag }} class="sr-only">{{ $banner->title }}</{{ $tag }}>
        <img src="{{ $banner->imageUrl() }}" alt="" class="h-full w-full object-cover" @if ($tag === 'h1') fetchpriority="high" @else loading="lazy" @endif>
    @elseif ($side)
        <div class="flex h-full flex-col items-center justify-center gap-3 p-5 text-center">
            <h2 class="text-2xl leading-snug font-bold">{{ $banner->title }}</h2>
            @if ($banner->subtitle)<p>{{ $banner->subtitle }}</p>@endif
            <span class="btn btn-honey group-hover:bg-honey-200">{{ $banner->button_text ?: __('See all products') }}</span>
            <x-art :name="$banner->art ?? 'gur'" class="-mt-3 h-28 2xl:h-40" />
        </div>
    @else
        <div class="flex h-full items-center p-5 sm:p-10">
            <div class="relative z-10 max-w-[62%]">
                <{{ $tag }} class="text-xl leading-snug font-bold sm:text-3xl sm:leading-snug 2xl:text-5xl 2xl:leading-snug">{{ $banner->title }}</{{ $tag }}>
                @if ($banner->subtitle)<p class="mt-2 hidden max-w-[44ch] leading-relaxed sm:block 2xl:text-lg">{{ $banner->subtitle }}</p>@endif
                <span class="btn btn-primary mt-4 group-hover:bg-green-800">{{ $banner->button_text ?: __('See all products') }}</span>
            </div>
            <x-art :name="$banner->art ?? 'jar'" class="absolute right-0 bottom-11 h-[55%] sm:right-6 sm:bottom-6 sm:h-[85%] xl:right-12" />
        </div>
    @endif
</a>

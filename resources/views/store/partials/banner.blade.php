{{-- A picture when one is uploaded, otherwise the text with a drawing. --}}
<a href="{{ $banner->url ? url($banner->url) : route('products.index') }}" class="group block h-full w-full overflow-hidden rounded-2xl bg-gur-100 text-ink">
    @if ($banner->imageUrl())
        <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title }}" @class(['w-full object-cover', 'h-full' => ! ($wide ?? false), 'max-h-96' => $wide ?? false]) @if ($eager ?? false) fetchpriority="high" @else loading="lazy" @endif>
    @else
        <span @class(['flex h-full items-center justify-between gap-4 p-6 sm:p-10', 'xl:px-16' => $wide ?? false])>
            <span class="max-w-[60ch]">
                <span role="heading" aria-level="2" class="block text-2xl leading-snug font-bold sm:text-4xl sm:leading-snug">{{ $banner->title }}</span>
                @if ($banner->subtitle)<span class="mt-2 block leading-relaxed sm:text-lg">{{ $banner->subtitle }}</span>@endif
                @if ($banner->button_text)<span class="btn btn-primary mt-5">{{ $banner->button_text }}</span>@endif
            </span>
            <x-art :name="$banner->art ?? 'jar'" class="w-1/3 max-w-64 shrink-0 self-end" />
        </span>
    @endif
</a>

@props(['light' => false])
@php $settings = app(App\Services\ShopSettings::class); $logo = $settings->picture('logo'); $tagline = $settings->get('brand.tagline'); @endphp
<a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
    @if ($logo)
        <img src="{{ $logo }}" alt="{{ config('app.name') }}" class="h-12 w-auto max-w-44 object-contain">
    @else
        {{-- Three sweets in a bowl. --}}
        <svg viewBox="0 0 48 48" class="size-12 shrink-0" aria-hidden="true">
            <path d="M5 22h38c0 11-8 19-19 19S5 33 5 22Z" @class(['fill-green-700' => ! $light, 'fill-white' => $light]) /><path d="M5 22h38c0 2-.2 3.500-.7 5H5.700C5.200 25.500 5 24 5 22Z" class="fill-honey-400" />
            <g fill="#fff" @class(['stroke-green-700' => ! $light, 'stroke-green-950' => $light]) stroke-width="2"><circle cx="16" cy="15" r="7" /><circle cx="32" cy="15" r="7" /><circle cx="24" cy="12" r="7" /></g>
        </svg>
        <span @class(['leading-tight', 'text-white' => $light, 'text-green-800' => ! $light])><b class="block text-2xl leading-7 font-bold">{{ config('app.name') }}</b>@if ($tagline)<span class="block text-xs whitespace-nowrap">{{ $tagline }}</span>@endif</span>
    @endif
</a>

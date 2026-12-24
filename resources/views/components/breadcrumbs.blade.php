{{-- The path to this page, for visitors and search engines. items: text => address, without "Home". --}}
@props(['items'])
@php $path = [__('Home') => route('home')] + $items; @endphp
<nav class="mb-4 text-sm text-muted" aria-label="{{ __('You are here') }}">
    <ol class="flex flex-wrap items-center gap-x-2">
        @foreach ($path as $text => $url)
            <li class="flex items-center gap-2">@if ($loop->last)<span aria-current="page">{{ $text }}</span>@else<a class="hover:underline" href="{{ $url }}">{{ $text }}</a><i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>@endif</li>
        @endforeach
    </ol>
</nav>
<x-json-ld :data="['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn ($text, $url, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $text, 'item' => $url], array_keys($path), array_values($path), array_keys(array_values($path)))]" />

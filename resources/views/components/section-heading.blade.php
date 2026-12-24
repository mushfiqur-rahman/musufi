@props(['id', 'title', 'href' => null, 'more' => null])
{{-- The heading of a part of the page, with a link to the whole list when there is one. --}}
<div {{ $attributes->class('mb-6 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1') }}>
    <h2 id="{{ $id }}" class="text-2xl sm:text-3xl">{{ $title }}</h2>
    @if ($href)<a class="link shrink-0 underline" href="{{ $href }}">{{ $more ?? __('View all items') }}</a>@endif
</div>

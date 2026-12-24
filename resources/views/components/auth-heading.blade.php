@props(['title', 'text' => null, 'icon' => 'fa-solid fa-user-lock'])
<div {{ $attributes->class('flex items-center gap-4') }}>
    <span class="grid size-17 shrink-0 place-items-center rounded-2xl bg-green-700 text-3xl text-white"><i class="{{ $icon }}" aria-hidden="true"></i></span>
    <div><h1 class="text-2xl">{{ $title }}</h1>@if ($text)<p class="mt-1">{{ $text }}</p>@endif</div>
</div>

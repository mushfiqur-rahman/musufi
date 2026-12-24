@props(['tone' => 'gray', 'icon' => null])
<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap',
    match ($tone) {
        'green' => 'bg-green-100 text-green-800',
        'amber' => 'bg-honey-100 text-honey-800',
        'blue' => 'bg-sky-100 text-sky-800',
        'violet' => 'bg-violet-100 text-violet-800',
        'red' => 'bg-red-100 text-red-800',
        default => 'bg-gray-100 text-gray-700',
    }]) }}>@if ($icon)<i class="fa-solid {{ $icon }}" aria-hidden="true"></i>@endif{{ $slot }}</span>

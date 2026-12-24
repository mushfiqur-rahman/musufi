{{-- The page has this menu twice, for large and small screens, so each needs its own name: opening one sub-menu closes the others with that name. --}}
<div class="mb-6"><x-logo light /></div>
<nav class="space-y-1 text-sm text-white" aria-label="Admin">
    @foreach ($topLinks as $link)@include('admin.partials.menu-link')@endforeach
    @foreach ($menu as $group)
        <details class="group" @if ($menuIsLong) name="{{ $name }}" @endif @if (! $menuIsLong || $group['links']->contains('current', true)) open @endif>
            <summary class="flex min-h-11 list-none items-center gap-3 rounded-lg px-3 hover:bg-white/10 [&::-webkit-details-marker]:hidden">
                <i class="fa-solid {{ $group['icon'] }} w-5 text-center" aria-hidden="true"></i>{{ $group['text'] }}
                <i class="fa-solid fa-chevron-down ml-auto text-xs transition-transform group-open:rotate-180" aria-hidden="true"></i>
            </summary>
            <div class="mt-1 mb-2 ml-5 space-y-1 border-l border-white/20 pl-2">
                @foreach ($group['links'] as $link)@include('admin.partials.menu-link')@endforeach
            </div>
        </details>
    @endforeach
</nav>

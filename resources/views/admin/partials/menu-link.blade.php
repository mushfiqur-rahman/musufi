<a href="{{ route($link['route']) }}" @if ($link['current']) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 hover:bg-white/10 aria-[current=page]:bg-green-700">
    <i class="fa-solid {{ $link['icon'] }} w-5 text-center" aria-hidden="true"></i>{{ $link['text'] }}
    @if ($link['route'] === 'admin.orders.index' && $newOrders)<span class="ml-auto rounded-full bg-honey-400 px-2 text-xs font-semibold text-ink" title="New orders">{{ $newOrders }}</span>@endif
</a>

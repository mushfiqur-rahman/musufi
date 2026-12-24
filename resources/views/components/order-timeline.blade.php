@props(['order'])
@php
    use App\Enums\OrderStatus;
    $reached = $order->events->unique(fn ($e) => $e->status->value)->keyBy(fn ($e) => $e->status->value);
    $lost = in_array($order->status->value, OrderStatus::lost(), true);
    // A cancelled or returned order shows the steps it went through, then how it ended.
    $steps = $lost ? $reached->map(fn ($e) => $e->status) : collect(OrderStatus::journey());
    $current = array_search($order->status, OrderStatus::journey(), true);
@endphp
<ol class="space-y-0">
    @foreach ($steps->values() as $i => $step)
        @php $done = $lost || $i <= $current; $event = $reached->get($step->value); @endphp
        <li class="relative flex gap-4 pb-6 last:pb-0">
            @unless ($loop->last)<span @class(['absolute top-9 bottom-0 left-4 w-0.5', $lost || $i < $current ? 'bg-green-700' : 'bg-line']) aria-hidden="true"></span>@endunless
            <span @class(['grid size-8 shrink-0 place-items-center rounded-full text-sm', 'bg-danger text-white' => $step->tone() === 'red', 'bg-green-700 text-white' => $done && $step->tone() !== 'red', 'bg-line text-muted' => ! $done])>
                <i class="fa-solid {{ $step->icon() }}" aria-hidden="true"></i>
            </span>
            <div class="pt-1">
                <p @class(['font-medium', 'text-muted' => ! $done])>{{ $step->label() }}</p>
                @if ($event)<p class="text-sm text-muted">{{ num($event->created_at->translatedFormat('j F Y, g:i A')) }}</p>@endif
            </div>
        </li>
    @endforeach
</ol>

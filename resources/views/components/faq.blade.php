@props(['items'])
<div {{ $attributes->class('divide-y divide-line rounded-xl border border-line bg-white') }}>
    @foreach ($items as $item)
        <details class="group px-4">
            <summary class="flex items-center justify-between gap-4 py-4 font-medium">{{ $item['q'] }}<i class="fa-solid fa-chevron-down text-sm text-green-800 transition-transform group-open:rotate-180" aria-hidden="true"></i></summary>
            <p class="pb-4 leading-relaxed text-muted">{{ $item['a'] }}</p>
        </details>
    @endforeach
</div>

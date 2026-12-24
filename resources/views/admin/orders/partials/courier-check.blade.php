{{-- What couriers say about this phone number. See App\Services\CourierHistory. --}}
<section class="panel">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-semibold">Customer check</h2>
        @if ($check)<x-badge :tone="$check->risk->tone()">{{ $check->risk->label() }}</x-badge>@endif
    </div>
    @if ($check)
        <p class="mt-3">{{ $check->risk->advice() }}</p>
        @if ($check->total)
            <p class="mt-1 text-sm text-muted">{{ $check->delivered }} of {{ $check->total }} parcels delivered ({{ $check->percent() }}%), {{ $check->failed }} cancelled or sent back.</p>
            <table class="mt-3 w-full text-left text-sm">
                <thead class="text-muted"><tr><th class="py-1 font-medium">Courier</th><th class="font-medium">Parcels</th><th class="font-medium">Delivered</th><th class="font-medium">Failed</th></tr></thead>
                <tbody class="divide-y divide-line">@foreach ($check->couriers as $c)<tr><td class="py-1.5">{{ $c['name'] }}</td><td>{{ $c['total'] }}</td><td>{{ $c['delivered'] }}</td><td>{{ $c['failed'] }}</td></tr>@endforeach</tbody>
            </table>
        @endif
        @if ($check->reasons)<ul class="mt-3 list-disc pl-5 text-sm text-muted">@foreach ($check->reasons as $reason)<li>{{ $reason }}</li>@endforeach</ul>@endif
        <p class="mt-3 text-xs text-muted">From BD Courier, {{ $check->updated_at->diffForHumans() }}</p>
    @else
        <p class="mt-2 text-sm text-muted">See how many parcels this phone number received or sent back before.</p>
    @endif
    @can('orders.manage')
        @if ($canCheck && (! $check || $check->updated_at->lt(now()->subDay())))
            <form method="post" action="{{ route('admin.orders.courier-check', $order) }}" class="mt-3">@csrf<button class="btn btn-outline btn-small"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>{{ $check ? 'Check again' : 'Check this customer' }}</button></form>
        @endif
    @endcan
</section>

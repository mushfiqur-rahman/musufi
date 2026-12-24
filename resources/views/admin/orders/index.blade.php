@php use App\Enums\{OrderStatus, PaymentStatus}; $keep = request()->only(['q', 'payment', 'from', 'to']); @endphp
<x-layouts.admin title="Orders">
    <x-slot:actions>
        <a class="btn btn-outline" href="{{ route('admin.orders.export', request()->query()) }}"><i class="fa-solid fa-file-csv" aria-hidden="true"></i>Download CSV</a>
        @can('orders.manage')<a class="btn btn-primary" href="{{ route('admin.orders.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New order</a>@endcan
    </x-slot:actions>
    <nav class="mb-4 flex gap-2 overflow-x-auto pb-2 text-sm [scrollbar-width:thin]" aria-label="Order step">
        <a href="{{ route('admin.orders.index', $keep) }}" @if (! request('status')) aria-current="page" @endif class="rounded-full border border-line bg-white px-3 py-1.5 whitespace-nowrap aria-[current=page]:bg-green-700 aria-[current=page]:text-white">All {{ $counts->sum() }}</a>
        @foreach (OrderStatus::cases() as $s)<a href="{{ route('admin.orders.index', $keep + ['status' => $s->value]) }}" @if (request('status') === $s->value) aria-current="page" @endif class="rounded-full border border-line bg-white px-3 py-1.5 whitespace-nowrap aria-[current=page]:bg-green-700 aria-[current=page]:text-white">{{ $s->label() }} {{ $counts[$s->value] ?? 0 }}</a>@endforeach
    </nav>
    <form class="panel mb-4 grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <x-input name="q" type="search" label="Order, phone, name or tracking" :value="request('q')" />
        <x-select name="payment" label="Payment" :options="collect(PaymentStatus::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label()])" :value="request('payment')" empty="Any" />
        <x-input name="from" type="date" label="From" :value="request('from')" />
        <x-input name="to" type="date" label="To" :value="request('to')" />
        <button class="btn btn-outline">Search</button>
    </form>
    <form method="get" action="{{ route('admin.orders.invoices') }}" target="_blank">
        <x-admin.table :heads="['', 'Order', 'Customer', 'Items', 'Total', 'Payment', 'Step']" :rows="$orders" empty="No orders match.">
            @foreach ($orders as $o)
                <tr>
                    <td><input type="checkbox" data-tick name="orders[]" value="{{ $o->number }}" class="size-5 accent-green-700" aria-label="Choose {{ $o->number }}"></td>
                    <td><a class="link" href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a><br><span class="whitespace-nowrap text-muted">{{ $o->created_at->format('j M, g:i A') }}</span></td>
                    <td>{{ $o->name }}<br><a class="link" href="tel:{{ $o->phone }}">{{ $o->phone }}</a>@if ($c = $checks->get($o->phone))<br><x-badge :tone="$c->risk->tone()">{{ $c->risk->label() }}{{ $c->total ? ', '.$c->percent().'%' : '' }}</x-badge>@endif</td>
                    <td class="min-w-48">{{ $o->items->map(fn ($i) => "{$i->product_name}, {$i->variant_label} × {$i->qty}")->implode('; ') }}</td>
                    <td class="font-medium">{{ taka($o->total) }}</td>
                    <td><x-badge :tone="$o->payment_status->tone()">{{ $o->payment_status->label() }}</x-badge><br><span class="text-muted">{{ $o->paymentLabel() }}</span></td>
                    <td><x-badge :tone="$o->status->tone()" :icon="$o->status->icon()">{{ $o->status->label() }}</x-badge></td>
                </tr>
            @endforeach
        </x-admin.table>
        @if ($orders->isNotEmpty())<div class="mt-4 flex items-center gap-4"><label class="flex items-center gap-2 text-sm"><input type="checkbox" data-tick-all class="size-5 accent-green-700"> All on this page</label><button class="btn btn-outline btn-small"><i class="fa-solid fa-print" aria-hidden="true"></i>Print invoices</button></div>@endif
    </form>
</x-layouts.admin>

@php use App\Enums\{OrderStatus, PaymentMethod, PaymentStatus}; $sources = App\Http\Requests\Admin\ManualOrderRequest::SOURCES; @endphp
<x-layouts.admin :title="'Order '.$order->number">
    <x-slot:actions><a class="btn btn-outline" target="_blank" href="{{ route('admin.orders.invoices', ['orders' => [$order->number]]) }}"><i class="fa-solid fa-print" aria-hidden="true"></i>Invoice</a></x-slot:actions>
    @if ($blocked || $duplicates->isNotEmpty() || $history['failed'] > $history['delivered'] || $order->hasOpenReturn())
        <ul class="mb-6 space-y-1 rounded-lg bg-honey-100 px-4 py-3 text-sm text-honey-800">
            @if ($blocked)<li><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> This phone number is blocked.</li>@endif
            @if ($history['failed'] > $history['delivered'])<li><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> More orders from this phone failed than arrived. Ask for the delivery charge first.</li>@endif
            @if ($duplicates->isNotEmpty())<li><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Same phone within a day, maybe a double order: @foreach ($duplicates as $d)<a class="underline" href="{{ route('admin.orders.show', $d) }}">{{ $d->number }}</a> @endforeach</li>@endif
            @if ($order->hasOpenReturn())<li><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> <a class="underline" href="{{ route('admin.returns.index') }}">The customer asked for a return.</a></li>@endif
        </ul>
    @endif
    <div class="grid items-start gap-6 xl:grid-cols-[1fr_24rem]">
        <div class="space-y-6">
            <section class="panel grid gap-6 sm:grid-cols-2">
                <div><h2 class="mb-1 font-semibold">Customer</h2><p>{{ $order->name }}@if ($order->user && ! $order->user->isStaff()) @can('customers.view')<a class="link text-sm" href="{{ route('admin.customers.show', $order->user) }}">account</a>@endcan @endif</p><p><a class="link" href="tel:{{ $order->phone }}"><i class="fa-solid fa-phone" aria-hidden="true"></i> {{ $order->phone }}</a></p>@if ($order->email)<p>{{ $order->email }}</p>@endif<p class="text-muted">{{ $order->address }}</p></div>
                <div><h2 class="mb-1 font-semibold">Earlier orders from this phone</h2><p class="text-sm">{{ $history['delivered'] }} delivered, {{ $history['failed'] }} cancelled or returned, {{ $history['open'] }} open</p><p class="mt-3 text-sm text-muted">Placed {{ $order->created_at->format('j M Y, g:i A') }}, {{ $sources[$order->source] ?? 'Website' }}</p>
                    @if ($order->ip)<p class="text-sm text-muted">From <a class="link" href="{{ route('admin.orders.index', ['q' => $order->ip]) }}">{{ $order->ip }}</a>, {{ App\Support\Visitor::device($order->user_agent) }}. {{ $sameNetwork ? $sameNetwork.' other '.Str::plural('order', $sameNetwork).' from this connection within a day.' : 'No other orders from this connection that day.' }}</p>@endif
                    @if ($order->customer_note)<p class="mt-2 rounded-lg bg-green-50 p-3 text-sm">{{ $order->customer_note }}</p>@endif</div>
            </section>
            <section class="panel"><x-order-items :$order /></section>
            @if ($check || $canCheck)@include('admin.orders.partials.courier-check')@endif
            @can('orders.manage')
                <form method="post" action="{{ route('admin.orders.shipping', $order) }}" class="panel grid gap-4 sm:grid-cols-3">
                    @csrf @method('put')
                    <h2 class="font-semibold sm:col-span-3">Courier</h2>
                    <x-input name="courier" label="Courier" :value="$order->courier" list="couriers" maxlength="40" /><datalist id="couriers">@foreach ($couriers as $c)<option value="{{ $c }}">@endforeach</datalist>
                    <x-input name="tracking_no" label="Tracking number" :value="$order->tracking_no" hint="The customer sees this" maxlength="60" />
                    <x-input name="courier_cost" type="number" min="0" label="Courier cost (taka)" :value="$order->courier_cost" hint="Used in the profit report" />
                    <x-textarea name="admin_note" wide="sm:col-span-3" rows="2" label="Private note" :value="$order->admin_note" maxlength="1000" />
                    <div><button class="btn btn-outline">Save courier</button></div>
                </form>
                <form method="post" action="{{ route('admin.orders.payment', $order) }}" class="panel grid gap-4 sm:grid-cols-3">
                    @csrf @method('put')
                    <h2 class="font-semibold sm:col-span-3">Payment</h2>
                    <x-select name="payment_method" label="Method" :options="collect(PaymentMethod::cases())->mapWithKeys(fn ($m) => [$m->value => $m === $order->payment_method ? $order->paymentLabel() : $m->label()])" :value="$order->payment_method" required />
                    <x-select name="payment_status" label="Status" :options="collect(PaymentStatus::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()])" :value="$order->payment_status" required />
                    <x-input name="payment_ref" label="Transaction ID" :value="$order->payment_ref" maxlength="60" />
                    <x-input name="paid_amount" type="number" min="0" max="{{ $order->total }}" label="Received (taka)" :value="$order->paid_amount" required />
                    <x-input name="refund_amount" type="number" min="0" label="Refunded (taka)" :value="$order->refund_amount" required />
                    <div class="self-end"><button class="btn btn-outline">Save payment</button></div>
                </form>
                @if ($order->payments->isNotEmpty())
                    <section class="panel">
                        <h2 class="font-semibold">Online payments</h2>
                        <ul class="mt-2 divide-y divide-line text-sm">@foreach ($order->payments as $p)<li class="flex flex-wrap justify-between gap-2 py-2"><span>{{ $p->created_at->format('j M, g:i A') }}, {{ taka($p->amount) }}, {{ $p->gateway->label() }}@if ($p->is_test) <b class="text-danger">Test</b>@endif</span><span class="text-muted">{{ $p->paid_at ? 'Paid with '.($p->method ?: $p->gateway->label()).', '.$p->trx_id : 'Not paid' }}</span></li>@endforeach</ul>
                        @if ($order->payments->contains('paid_at', null))<form method="post" action="{{ route('admin.orders.payment-check', $order) }}" class="mt-3">@csrf<button class="btn btn-outline btn-small">Ask the payment company again</button></form>@endif
                    </section>
                @endif
            @endcan
        </div>
        <div class="space-y-6">
            <section class="panel">
                <p class="mb-4"><x-badge :tone="$order->status->tone()" :icon="$order->status->icon()">{{ $order->status->label() }}</x-badge></p>
                @can('orders.manage')
                    @if ($order->status->next())
                        <form method="post" action="{{ route('admin.orders.status', $order) }}" class="space-y-4">
                            @csrf
                            <x-input name="note" label="Note for the history (optional)" maxlength="500" />
                            @if (in_array(OrderStatus::Returned, $order->status->next(), true))<x-toggle name="restock" label="If returned, put the items back in stock" />@endif
                            <div class="flex flex-wrap gap-2">@foreach ($order->status->next() as $next)<button name="status" value="{{ $next->value }}" class="btn {{ $next->tone() === 'red' ? 'btn-danger' : 'btn-primary' }}"><i class="fa-solid {{ $next->icon() }}" aria-hidden="true"></i>{{ $next->label() }}</button>@endforeach</div>
                        </form>
                    @else
                        <p class="text-sm text-muted">This order is finished.</p>
                    @endif
                @endcan
            </section>
            <section class="panel">
                <h2 class="mb-3 font-semibold">History</h2>
                <ol class="space-y-3 text-sm">@foreach ($order->events->reverse() as $e)<li><b class="font-medium">{{ $e->status->label() }}</b><span class="block text-muted">{{ $e->created_at->format('j M Y, g:i A') }}{{ $e->user ? ', '.$e->user->name : '' }}</span>@if ($e->note)<span class="block">{{ $e->note }}</span>@endif</li>@endforeach</ol>
            </section>
            @can('orders.manage')
                @unless ($blocked)<form method="post" action="{{ route('admin.blocked-phones.store') }}" data-confirm="Stop {{ $order->phone }} from ordering online?">@csrf<input type="hidden" name="phone" value="{{ $order->phone }}"><input type="hidden" name="reason" value="From order {{ $order->number }}"><button class="btn btn-danger btn-small"><i class="fa-solid fa-phone-slash" aria-hidden="true"></i>Block this phone number</button></form>@endunless
            @endcan
        </div>
    </div>
</x-layouts.admin>

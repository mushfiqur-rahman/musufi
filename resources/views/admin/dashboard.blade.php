@php use App\Enums\OrderStatus; $peak = max(1, $days->max()); @endphp
<x-layouts.admin title="Dashboard">
    @can('orders.manage')<x-slot:actions><a class="btn btn-primary" href="{{ route('admin.orders.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New order</a></x-slot:actions> @endcan
    @if ($noPhone)
        @can('settings.manage')<p class="mb-4 rounded-lg bg-honey-100 px-4 py-3 text-honey-800">The shop shows no phone number yet, so customers cannot call you. <a class="font-medium underline" href="{{ route('admin.settings.edit') }}">Add your number</a></p>@endcan
    @endif
    @can('finance.manage')
        <section class="panel mb-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><h2 class="font-semibold">Income from delivered orders</h2><a class="link text-sm" href="{{ route('admin.reports') }}">Full report</a></div>
            <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($income as $i)
                    <div class="border-l-4 border-green-700 pl-4"><dt class="text-sm text-muted"><a class="hover:underline" href="{{ route('admin.reports', ['range' => $i['period']->value]) }}">{{ $i['period']->quickLabel() }}</a></dt><dd class="text-2xl font-semibold">{{ taka($i['income']) }}</dd><dd class="text-sm text-muted">Profit <span @class(['font-semibold', 'text-danger' => $i['profit'] < 0, 'text-green-800' => $i['profit'] >= 0])>{{ taka($i['profit']) }}</span></dd></div>
                @endforeach
            </dl>
        </section>
    @endcan
    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Sales today', taka($today['sales']), $today['orders'].' orders'],
            ['Sales this month', taka($month['sales']), $month['orders'].' orders'],
            ['To call and confirm', $counts[OrderStatus::New->value] ?? 0, 'new orders'],
            ['Cash with couriers', taka($cash), 'delivered, not paid to you yet'],
        ] as [$label, $value, $note])
            <div class="panel"><dt class="text-sm text-muted">{{ $label }}</dt><dd class="mt-1 text-3xl font-semibold">{{ $value }}</dd><dd class="text-sm text-muted">{{ $note }}</dd></div>
        @endforeach
    </dl>
    @can('finance.manage')
        <p class="mt-4 rounded-lg border border-line bg-white px-4 py-3">Expenses today: <b>{{ taka($spent) }}</b> <a class="link ml-2 text-sm" href="{{ route('admin.expenses.index') }}">Add or change</a></p>
    @endcan
    @if ($returns || $reviews)
        <p class="mt-4 flex flex-wrap gap-4 rounded-lg bg-honey-100 px-4 py-3 text-sm text-honey-800">
            @if ($returns) @can('orders.view')<a class="underline" href="{{ route('admin.returns.index') }}">{{ $returns }} return requests to decide</a>@endcan @endif
            @if ($reviews) @can('marketing.manage')<a class="underline" href="{{ route('admin.reviews.index') }}">{{ $reviews }} reviews to check</a>@endcan @endif
        </p>
    @endif
    <div class="mt-6 grid gap-6 xl:grid-cols-[2fr_1fr]">
        <section class="panel">
            <h2 class="mb-4 font-semibold">Sales in the last 14 days</h2>
            <svg viewBox="0 0 700 220" class="w-full" role="img" aria-label="Bar chart of sales per day. The table below has the numbers.">
                <line x1="0" y1="190" x2="700" y2="190" stroke="#dce5dd" />
                <text x="0" y="12" font-size="12" fill="#55665b">{{ taka($peak) }}</text>
                @foreach ($days as $day => $sales)
                    @php $h = round($sales / $peak * 165); $x = $loop->index * 50; @endphp
                    <rect x="{{ $x + 9 }}" y="{{ 190 - $h }}" width="32" height="{{ $h }}" rx="3" class="fill-green-700"><title>{{ $day }}: {{ taka($sales) }}</title></rect>
                    <text x="{{ $x + 25 }}" y="208" font-size="11" text-anchor="middle" fill="#55665b">{{ Carbon\Carbon::parse($day)->format('j M') }}</text>
                @endforeach
            </svg>
            <details class="mt-2 text-sm"><summary class="link">Show as a table</summary><table class="data mt-2"><thead><tr><th scope="col">Day</th><th scope="col">Sales</th></tr></thead><tbody>@foreach ($days as $day => $sales)<tr><td>{{ $day }}</td><td>{{ taka($sales) }}</td></tr>@endforeach</tbody></table></details>
        </section>
        <section class="panel">
            <h2 class="mb-4 font-semibold">Orders by step</h2>
            <ul class="space-y-1">
                @foreach (OrderStatus::cases() as $status)
                    <li>@can('orders.view')<a class="flex items-center justify-between rounded-lg px-2 py-1.5 hover:bg-green-50" href="{{ route('admin.orders.index', ['status' => $status->value]) }}"><x-badge :tone="$status->tone()" :icon="$status->icon()">{{ $status->label() }}</x-badge><b>{{ $counts[$status->value] ?? 0 }}</b></a>@else<span class="flex items-center justify-between px-2 py-1.5">{{ $status->label() }}<b>{{ $counts[$status->value] ?? 0 }}</b></span>@endcan</li>
                @endforeach
            </ul>
        </section>
        @can('orders.view')
            <section>
                <h2 class="mb-3 font-semibold">Waiting for your call, oldest first</h2>
                <x-admin.table :heads="['Order', 'Customer', 'Items', 'Total']" :rows="$waiting" empty="No orders are waiting.">
                    @foreach ($waiting as $o)<tr><td><a class="link" href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a><br><span class="text-muted">{{ $o->created_at->diffForHumans() }}</span></td><td>{{ $o->name }}<br><a class="link" href="tel:{{ $o->phone }}">{{ $o->phone }}</a></td><td>{{ $o->items->map(fn ($i) => "{$i->product_name} × {$i->qty}")->implode(', ') }}</td><td>{{ taka($o->total) }}</td></tr>@endforeach
                </x-admin.table>
            </section>
        @endcan
        <div class="space-y-6">
            <section class="panel"><h2 class="mb-3 font-semibold">Best sellers this month</h2>@forelse ($top as $p)<p class="flex justify-between gap-3 border-b border-line py-2 text-sm last:border-0"><span>{{ $p->name }} <span class="text-muted">× {{ $p->qty }}</span></span><b>{{ taka($p->sales) }}</b></p>@empty<p class="text-sm text-muted">No sales yet this month.</p>@endforelse</section>
            <section class="panel"><h2 class="mb-3 font-semibold">Low stock</h2>@forelse ($low as $v)<p class="flex justify-between gap-3 border-b border-line py-2 text-sm last:border-0"><span>{{ $v->product->name }}, {{ $v->label }}</span><b class="text-danger">{{ $v->stock }}</b></p>@empty<p class="text-sm text-muted">Nothing is running low.</p>@endforelse</section>
        </div>
    </div>
</x-layouts.admin>

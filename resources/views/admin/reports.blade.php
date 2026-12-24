@php
    use App\Enums\Period;
    $keep = ['from' => $range ? null : $from->toDateString(), 'to' => $range ? null : $to->toDateString(), 'range' => $range?->value];
    $sums = [['Income, with delivery charges', $profit['income']], ['Cost of goods', -$profit['goods']], ['Courier cost', -$profit['courier']], ['Expenses', -$profit['expenses']]];
@endphp
<x-layouts.admin title="Income and profit">
    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Choose a time">
        @foreach (Period::cases() as $p)<a href="{{ route('admin.reports', ['range' => $p->value, 'by' => $by->value]) }}" @if ($range === $p) aria-current="true" @endif class="btn btn-outline aria-[current=true]:bg-green-700 aria-[current=true]:text-white">{{ $p->quickLabel() }}</a>@endforeach
    </nav>
    <form class="panel mb-6 grid items-end gap-3 sm:grid-cols-4">
        <input type="hidden" name="by" value="{{ $by->value }}">
        <x-input name="from" type="date" label="From" :value="$from->toDateString()" />
        <x-input name="to" type="date" label="To" :value="$to->toDateString()" />
        <button class="btn btn-outline">Show these dates</button>
    </form>

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <section class="panel">
            <h2 class="font-semibold">{{ $from->format('j M Y') }}@unless ($from->isSameDay($to)) to {{ $to->format('j M Y') }}@endunless</h2>
            <p class="mb-4 text-sm text-muted">{{ $profit['orders'] }} delivered {{ Str::plural('order', $profit['orders']) }}, counted on the day of delivery</p>
            <dl class="divide-y divide-line">
                @foreach ($sums as [$text, $amount])<div class="flex justify-between py-2"><dt>{{ $text }}</dt><dd>{{ taka($amount) }}</dd></div>@endforeach
                <div class="flex justify-between py-3 text-xl font-semibold"><dt>Profit</dt><dd @class(['text-danger' => $profit['profit'] < 0, 'text-green-800' => $profit['profit'] >= 0])>{{ taka($profit['profit']) }}</dd></div>
            </dl>
            @if ($profit['missing_costs'])<p class="mt-3 rounded-lg bg-honey-100 p-3 text-sm text-honey-800">{{ $profit['missing_costs'] }} sold lines have no cost price, so the real profit is lower. Add a purchase, or fill in "Your cost" on the product page.</p>@endif
        </section>
        <section class="panel">
            <h2 class="mb-4 font-semibold">Also in this time</h2>
            <dl class="divide-y divide-line">
                <div class="flex justify-between gap-4 py-2"><dt>New orders, without cancelled and returned ones</dt><dd class="text-right">{{ $sales['orders'] }} worth {{ taka($sales['sales']) }}</dd></div>
                <div class="flex justify-between gap-4 py-2"><dt>Paid for goods to sell again</dt><dd>{{ taka($purchases) }}</dd></div>
            </dl>
            <p class="mt-3 text-sm text-muted">What you pay for goods counts as a cost when they are sold, so it is not taken from the profit twice. Do not add it under Expenses.</p>
        </section>
    </div>

    <section class="mt-8" id="rows">
        <div class="mb-3 flex flex-wrap items-center gap-3">
            <h2 class="mr-auto font-semibold">Income by {{ Str::lower($by->label()) }}</h2>
            <nav class="flex flex-wrap gap-2" aria-label="One row for each">
                @foreach (Period::cases() as $p)<a href="{{ route('admin.reports', array_filter($keep) + ['by' => $p->value]) }}#rows" @if ($by === $p) aria-current="true" @endif class="btn btn-outline btn-small aria-[current=true]:bg-green-700 aria-[current=true]:text-white">{{ $p->label() }}</a>@endforeach
            </nav>
        </div>
        <x-admin.table :heads="[$by->label(), 'Orders', 'Income', 'Cost of goods', 'Courier', 'Expenses', 'Profit']" :rows="$rows">
            @foreach ($rows as $row)
                <tr>
                    <th scope="row" class="whitespace-nowrap">{{ $row['label'] }}</th><td>{{ $row['orders'] }}</td><td class="font-semibold">{{ taka($row['income']) }}</td><td>{{ taka($row['goods']) }}</td><td>{{ taka($row['courier']) }}</td><td>{{ taka($row['expenses']) }}</td>
                    <td @class(['font-semibold', 'text-danger' => $row['profit'] < 0, 'text-green-800' => $row['profit'] > 0])>{{ taka($row['profit']) }}</td>
                </tr>
            @endforeach
        </x-admin.table>
    </section>

    <section class="mt-8">
        <h2 class="mb-3 font-semibold">What each product earned</h2>
        <x-admin.table :heads="['Product', 'Sold', 'Sales', 'Cost', 'Earned', 'Of each 100 taka']" :rows="$products" empty="No delivered orders in this time.">
            @foreach ($products as $p)
                @php $earned = $p->sales - $p->cost; @endphp
                <tr>
                    <td class="font-medium">{{ $p->name }} @if ($p->resale)<x-badge>Bought to sell</x-badge>@endif</td><td>{{ $p->qty }}</td><td>{{ taka((int) $p->sales) }}</td>
                    <td>{{ taka((int) $p->cost) }}@if ($p->unknown)<br><span class="text-honey-800">Some costs are missing</span>@endif</td>
                    <td @class(['font-semibold', 'text-danger' => $earned < 0])>{{ taka((int) $earned) }}</td><td>{{ $p->sales > 0 ? taka((int) round($earned * 100 / $p->sales)) : '' }}</td>
                </tr>
            @endforeach
        </x-admin.table>
    </section>
</x-layouts.admin>

<x-layouts.admin :title="$customer->name">
    <div class="grid items-start gap-6 xl:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
        <x-admin.table :heads="['Order', 'Date', 'Total', 'Step']" :rows="$orders" empty="No orders yet.">
            @foreach ($orders as $o)<tr><td><a class="link" href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a></td><td>{{ $o->created_at->format('j M Y') }}</td><td>{{ taka($o->total) }}</td><td><x-badge :tone="$o->status->tone()">{{ $o->status->label() }}</x-badge></td></tr>@endforeach
        </x-admin.table>
        @can('activity.view')
            <section>
                <h2 class="mb-3 font-semibold">What this customer did lately</h2>
                <x-admin.table :heads="['When', 'What', 'From']" :rows="$activity" empty="Nothing recorded yet.">
                    @foreach ($activity as $l)<tr><td class="whitespace-nowrap">{{ $l->created_at->format('j M Y, g:i A') }}</td><td><b class="font-medium">{{ $l->title() }}</b><br><span class="text-muted">{{ $l->subject }}</span></td><td>{{ $l->ip }}<br><span class="text-muted">{{ App\Support\Visitor::device($l->user_agent) }}</span></td></tr>@endforeach
                </x-admin.table>
            </section>
        @endcan
        </div>
        <div class="space-y-6">
            <section class="panel text-sm"><p>{{ $customer->email }}</p><p>{{ $customer->phone }}</p><p class="text-muted">Joined {{ $customer->created_at->format('j M Y') }}</p>@foreach ($customer->addresses as $a)<p class="mt-3"><b class="font-medium">{{ $a->label }}</b><br>{{ $a->full() }}</p>@endforeach</section>
            @can('customers.manage')<form method="post" action="{{ route('admin.customers.update', $customer) }}" class="panel space-y-4">@csrf @method('put')<x-textarea name="admin_notes" label="Private notes" :value="$customer->admin_notes" maxlength="2000" /><x-toggle name="blocked" label="Block this account" :checked="$customer->isBlocked()" /><button class="btn btn-primary">Save customer</button></form>@endcan
        </div>
    </div>
</x-layouts.admin>

<x-layouts.admin title="Customers">
    <form class="panel mb-4 flex items-end gap-3"><x-input name="q" type="search" label="Name, email or phone" :value="request('q')" wide="grow" /><button class="btn btn-outline">Search</button></form>
    <x-admin.table :heads="['Customer', 'Phone', 'Orders', 'Spent', 'Last order', '']" :rows="$customers" empty="No customers match.">
        @foreach ($customers as $c)<tr><td><b class="font-medium">{{ $c->name }}</b> @if ($c->isBlocked())<x-badge tone="red">Blocked</x-badge>@endif<br><span class="text-muted">{{ $c->email }}</span></td><td>{{ $c->phone }}</td><td>{{ $c->orders_count }}</td><td>{{ taka($c->spent) }}</td><td>{{ $c->orders_max_created_at ? Carbon\Carbon::parse($c->orders_max_created_at)->format('j M Y') : 'None' }}</td><td><a class="btn btn-outline btn-small" href="{{ route('admin.customers.show', $c) }}">Open</a></td></tr>@endforeach
    </x-admin.table>
</x-layouts.admin>

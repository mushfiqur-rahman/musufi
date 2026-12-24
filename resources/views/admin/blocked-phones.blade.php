<x-layouts.admin title="Blocked numbers">
    <p class="mb-4 text-sm text-muted">These numbers cannot order on the website. You can still make an order for them yourself.</p>
    @can('orders.manage')<form method="post" action="{{ route('admin.blocked-phones.store') }}" class="panel mb-4 grid items-end gap-3 sm:grid-cols-3">@csrf<x-input name="phone" label="Mobile number" required /><x-input name="reason" label="Reason" maxlength="200" /><button class="btn btn-primary">Block number</button></form>@endcan
    <x-admin.table :heads="['Phone', 'Reason', 'Since', '']" :rows="$phones" empty="No blocked numbers.">
        @foreach ($phones as $p)<tr><td>{{ $p->phone }}</td><td>{{ $p->reason }}</td><td>{{ $p->created_at->format('j M Y') }}</td><td>@can('orders.manage')<x-admin.delete :action="route('admin.blocked-phones.destroy', $p)" question="Let this number order again?" text="Unblock" />@endcan</td></tr>@endforeach
    </x-admin.table>
</x-layouts.admin>

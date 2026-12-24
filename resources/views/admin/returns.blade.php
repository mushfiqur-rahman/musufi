@php use App\Enums\ModerationStatus; @endphp
<x-layouts.admin title="Returns">
    <p class="mb-4 text-sm text-muted">Decide here, then open the order to change its step and record the refund.</p>
    <x-admin.table :heads="['Order', 'Customer', 'What happened', 'Decision']" :rows="$returns" empty="No return requests.">
        @foreach ($returns as $r)
            <tr>
                <td><a class="link" href="{{ route('admin.orders.show', $r->order) }}">{{ $r->order->number }}</a><br><span class="text-muted">{{ $r->created_at->format('j M Y') }}</span></td>
                <td>{{ $r->user->name }}<br>{{ $r->order->phone }}</td>
                <td class="max-w-md"><b class="font-medium">{{ $r->reason->label() }}</b><br>{{ $r->details }}</td>
                <td>
                    @if ($r->status === ModerationStatus::Pending) @can('orders.manage')
                        <form method="post" action="{{ route('admin.returns.update', $r) }}" class="min-w-56 space-y-2">@csrf @method('put')
                            <input name="admin_note" class="control" placeholder="Message to the customer" aria-label="Message to the customer" maxlength="500">
                            <button name="status" value="approved" class="btn btn-primary btn-small">Accept</button> <button name="status" value="rejected" class="btn btn-danger btn-small">Refuse</button>
                        </form>
                    @endcan @else <x-badge :tone="$r->status->tone()">{{ $r->status->label() }}</x-badge><p class="mt-1 text-muted">{{ $r->admin_note }}</p> @endif
                </td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>

<x-layouts.admin title="Reviews">
    <x-admin.table :heads="['Product', 'Review', 'Decision']" :rows="$reviews" empty="No reviews yet.">
        @foreach ($reviews as $r)<tr><td>{{ $r->product->name }}<br><span class="text-muted">{{ $r->user->name }}, {{ $r->created_at->format('j M Y') }}</span></td><td class="max-w-md"><b>{{ $r->rating }} of 5</b> <x-badge :tone="$r->status->tone()">{{ $r->status->label() }}</x-badge><p class="mt-1">{{ $r->body }}</p></td><td><form method="post" action="{{ route('admin.reviews.update', $r) }}" class="min-w-56 space-y-2">@csrf @method('put')<input name="reply" value="{{ $r->reply }}" class="control" placeholder="Public reply (optional)" aria-label="Public reply" maxlength="1000"><button name="status" value="approved" class="btn btn-primary btn-small">Show in shop</button> <button name="status" value="rejected" class="btn btn-danger btn-small">Do not show</button></form></td></tr>@endforeach
    </x-admin.table>
</x-layouts.admin>

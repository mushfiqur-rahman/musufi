<x-layouts.admin title="Stock">
    <x-slot:actions><a class="btn btn-outline" href="{{ route('admin.inventory.index', request()->boolean('low') ? [] : ['low' => 1]) }}">{{ request()->boolean('low') ? 'Show all' : 'Only low stock' }}</a></x-slot:actions>
    <p class="mb-4 text-sm text-muted">Leave the stock empty to sell a size without counting it.</p>
    <x-admin.table :heads="['Product', 'Size', 'In stock and warning level']" :rows="$variants">
        @foreach ($variants as $v)
            <tr><td>{{ $v->product->name }}</td><td>{{ $v->label }} @if ($v->isLow())<x-badge tone="red">Low</x-badge>@endif</td>
                <td>@can('products.manage')<form method="post" action="{{ route('admin.inventory.update', $v) }}" class="flex items-center gap-2">@csrf @method('put')<input name="stock" type="number" min="0" value="{{ $v->stock }}" class="control w-28" aria-label="Stock of {{ $v->product->name }}, {{ $v->label }}" placeholder="Not counted"><input name="low_stock" type="number" min="0" value="{{ $v->low_stock }}" class="control w-24" aria-label="Warning level" required><button class="btn btn-outline btn-small">Save</button></form>@else {{ $v->stock ?? 'Not counted' }} @endcan</td></tr>
        @endforeach
    </x-admin.table>
    <h2 class="mt-8 mb-3 font-semibold">Latest changes</h2>
    <x-admin.table :heads="['When', 'Product', 'Change', 'Why', 'Who']" :rows="$movements" empty="No changes yet.">
        @foreach ($movements as $m)<tr><td class="whitespace-nowrap">{{ $m->created_at->format('j M, g:i A') }}</td><td>{{ $m->variant->product->name }}, {{ $m->variant->label }}</td><td>{{ $m->change > 0 ? '+' : '' }}{{ $m->change }}</td><td>{{ $m->reason }}</td><td>{{ $m->user?->name ?? 'Customer' }}</td></tr>@endforeach
    </x-admin.table>
</x-layouts.admin>

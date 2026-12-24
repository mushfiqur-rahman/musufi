<x-layouts.admin title="Purchases">
    <p class="mb-4 max-w-3xl text-muted">Goods you buy to sell again. Saving a purchase adds the pieces to the stock and works out the average cost of that size, so the profit report knows what each sale cost you.</p>
    <dl class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="panel"><dt class="text-sm text-muted">Bought in {{ now()->format('F Y') }}</dt><dd class="mt-1 text-3xl font-semibold">{{ taka($month) }}</dd><dd class="text-sm text-muted">with transport</dd></div>
        <div class="panel"><dt class="text-sm text-muted">Suppliers</dt><dd class="mt-1 text-3xl font-semibold">{{ $suppliers->count() }}</dd></div>
    </dl>

    <form method="post" action="{{ route('admin.purchases.store') }}" class="panel mb-6 grid items-start gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @csrf
        <h2 class="font-semibold sm:col-span-2 xl:col-span-4">Add a purchase</h2>
        <x-input name="bought_on" type="date" label="Date" :value="now()->toDateString()" :max="now()->toDateString()" required />
        <x-select name="supplier_id" label="Supplier" :options="$suppliers->pluck('name', 'id')" empty="Not chosen" />
        <x-select name="variant_id" wide="sm:col-span-2" label="Product and size" :options="$sizes" empty="Choose" required />
        <x-input name="qty" type="number" min="1" label="Pieces" required />
        <x-input name="unit_cost" type="number" min="0" label="Price for one (taka)" required />
        <x-input name="extra_cost" type="number" min="0" label="Transport and other costs (taka)" hint="For the whole purchase. It is shared over the pieces." />
        <x-input name="note" label="Note" maxlength="200" />
        <div class="sm:col-span-2 xl:col-span-4"><button class="btn btn-primary">Save purchase</button></div>
    </form>

    <details class="panel mb-6" @if (session('suppliers_open') || $errors->supplier->any()) open @endif>
        <summary class="link">Change the supplier list</summary>
        @foreach ($errors->supplier->all() as $message)<p class="mt-3 text-sm text-danger" role="alert">{{ $message }}</p>@endforeach
        <div class="mt-4 space-y-3">
            @foreach ($suppliers as $supplier)
                <div class="flex flex-wrap items-center gap-2">
                    <form method="post" action="{{ route('admin.suppliers.update', $supplier) }}" class="flex grow flex-wrap gap-2 sm:flex-nowrap">@csrf @method('put')
                        <input name="supplier_name" value="{{ $supplier->name }}" class="control" aria-label="Name of {{ $supplier->name }}" maxlength="80" required>
                        <input name="supplier_phone" value="{{ $supplier->phone }}" class="control" aria-label="Phone of {{ $supplier->name }}" placeholder="Phone" maxlength="20">
                        <button class="btn btn-outline btn-small">Save</button>
                    </form>
                    <a class="link text-sm" href="{{ route('admin.purchases.index', ['supplier' => $supplier->id]) }}">{{ $supplier->purchases_count }} {{ Str::plural('purchase', $supplier->purchases_count) }}</a>
                    <x-admin.delete :action="route('admin.suppliers.destroy', $supplier)" question="Remove this supplier? Earlier purchases are kept." text="Remove" />
                </div>
            @endforeach
        </div>
        <form method="post" action="{{ route('admin.suppliers.store') }}" class="mt-5 flex max-w-2xl flex-wrap gap-2 border-t border-line pt-5 sm:flex-nowrap">@csrf
            <input name="supplier_name" class="control" placeholder="Name of a new supplier" aria-label="Name of a new supplier" maxlength="80" required>
            <input name="supplier_phone" class="control" placeholder="Phone" aria-label="Phone of the new supplier" maxlength="20">
            <button class="btn btn-primary btn-small">Add supplier</button>
        </form>
    </details>

    @if ($chosen)<p class="mb-3">Only purchases from {{ $suppliers->firstWhere('id', $chosen)?->name ?? 'this supplier' }}. <a class="link" href="{{ route('admin.purchases.index') }}">Show all</a></p>@endif
    <x-admin.table :heads="['Date', 'Product', 'Supplier', 'Pieces', 'Price for one', 'Transport', 'Total', 'Real cost of one', '']" :rows="$purchases" empty="No purchases yet. Add the first one above.">
        @foreach ($purchases as $p)
            <tr>
                <td class="whitespace-nowrap">{{ $p->bought_on->format('j M Y') }}</td>
                <td class="font-medium">{{ $p->item }}@if ($p->note)<br><span class="font-normal text-muted">{{ $p->note }}</span>@endif</td>
                <td>{{ $p->supplier?->name }}</td><td>{{ $p->qty }}</td><td>{{ taka($p->unit_cost) }}</td><td>{{ taka($p->extra_cost) }}</td>
                <td class="font-semibold">{{ taka($p->total()) }}</td><td>{{ taka($p->costEach()) }}</td>
                <td><x-admin.delete :action="route('admin.purchases.destroy', $p)" question="Delete this purchase? Its pieces are taken out of the stock again." /></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>

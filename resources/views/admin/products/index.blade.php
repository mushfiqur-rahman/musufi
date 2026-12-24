<x-layouts.admin title="Products">
    @can('products.manage')<x-slot:actions><a class="btn btn-primary" href="{{ route('admin.products.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New product</a></x-slot:actions> @endcan
    <form class="panel mb-4 grid items-end gap-3 sm:grid-cols-4">
        <x-input name="q" type="search" label="Name" :value="request('q')" />
        <x-select name="category" label="Category" :options="$categories->pluck('name', 'id')" :value="request('category')" empty="All" />
        <x-select name="status" label="Status" :options="collect(App\Enums\ProductStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])" :value="request('status')" empty="Any" />
        <button class="btn btn-outline">Search</button>
    </form>
    <x-admin.table :heads="['', 'Product', 'Sizes and prices', 'Stock', 'Status', '']" :rows="$products" empty="No products match.">
        @foreach ($products as $p)
            <tr>
                <td><x-product-picture :product="$p" class="size-14 rounded-lg" /></td>
                <td><b class="font-medium">{{ $p->name }}</b><br><span class="text-muted">{{ $p->category->name }}</span></td>
                <td>@foreach ($p->variants as $v)<span class="block whitespace-nowrap">{{ $v->label }}: {{ taka($v->price) }}</span>@endforeach</td>
                <td>@foreach ($p->variants as $v)<span @class(['block', 'font-semibold text-danger' => $v->isLow()])>{{ $v->stock ?? 'Not counted' }}</span>@endforeach</td>
                <td><x-badge :tone="$p->status->tone()">{{ $p->status->label() }}</x-badge></td>
                <td class="whitespace-nowrap">@can('products.manage')<a class="btn btn-outline btn-small" href="{{ route('admin.products.edit', $p) }}">Edit</a>@endcan</td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>

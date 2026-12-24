@php
    $sizes = $products->flatMap(fn ($p) => $p->activeVariants->mapWithKeys(fn ($v) => [$v->id => "{$p->name}, {$v->label} (".taka($v->price).($v->inStock() ? ')' : ', out of stock)')]));
    $rows = array_values((array) old('items', [[]]));
@endphp
<x-layouts.admin title="New order">
    <form method="post" action="{{ route('admin.orders.store') }}" class="grid items-start gap-6 xl:grid-cols-2">
        @csrf
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">Customer</h2><x-address-fields :$geo /><x-input name="email" type="email" wide="sm:col-span-2" label="Email (optional)" hint="They get the order details by email" maxlength="255" /></section>
        <div class="space-y-6">
            <section class="panel" data-rows>
                <h2 class="mb-4 font-semibold">Products</h2>
                <div class="space-y-3" data-row-list>@foreach ($rows as $i => $row)@include('admin.orders.partials.item-row')@endforeach</div>
                <template>@include('admin.orders.partials.item-row', ['i' => '__i__', 'row' => []])</template>
                <button type="button" class="btn btn-outline btn-small mt-3" data-add-row><i class="fa-solid fa-plus" aria-hidden="true"></i>Add another</button>
            </section>
            <section class="panel grid gap-4 sm:grid-cols-2">
                <x-select name="source" label="Order came from" :options="$sources" required />
                <x-select name="payment_method" label="Payment" :options="collect($methods)->pluck('label', 'value')" required />
                <x-input name="payment_ref" label="Transaction ID" maxlength="60" />
                <x-input name="coupon" label="Coupon code" maxlength="30" />
                <x-textarea name="admin_note" wide="sm:col-span-2" rows="2" label="Private note" maxlength="1000" />
            </section>
            <button class="btn btn-primary">Create order</button>
        </div>
    </form>
</x-layouts.admin>

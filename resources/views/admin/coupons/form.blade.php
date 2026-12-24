<x-layouts.admin :title="$coupon->exists ? 'Edit coupon' : 'New coupon'">
    <form method="post" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="panel grid max-w-3xl gap-4 sm:grid-cols-2">
        @csrf @if ($coupon->exists) @method('put') @endif
        <x-input name="code" label="Code" hint="English letters, numbers and hyphens, like EID10" :value="$coupon->code" required maxlength="30" />
        <x-select name="type" label="Type" :options="collect($types)->mapWithKeys(fn ($t) => [$t->value => $t->label()])" :value="$coupon->type" required />
        <x-input name="value" type="number" min="0" label="Percent or taka" hint="Not used for free delivery" :value="$coupon->value" />
        <x-input name="max_discount" type="number" min="1" label="Most it can take off (taka)" hint="For percent coupons" :value="$coupon->max_discount" />
        <x-input name="min_subtotal" type="number" min="0" label="Smallest order (taka)" :value="$coupon->min_subtotal" required />
        <x-input name="per_customer" type="number" min="1" label="Uses per customer" :value="$coupon->per_customer" required />
        <x-input name="usage_limit" type="number" min="1" label="Total uses" hint="Empty means no limit" :value="$coupon->usage_limit" />
        <x-input name="note" label="Private note" :value="$coupon->note" maxlength="200" />
        <x-input name="starts_at" type="datetime-local" label="Starts" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
        <x-input name="ends_at" type="datetime-local" label="Ends" :value="$coupon->ends_at?->format('Y-m-d\TH:i')" />
        <x-toggle name="is_active" label="Coupon is on" :checked="$coupon->is_active" />
        <div class="sm:col-span-2"><button class="btn btn-primary">Save coupon</button></div>
    </form>
</x-layouts.admin>

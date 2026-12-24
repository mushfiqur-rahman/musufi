@php use App\Enums\CouponType; @endphp
<x-layouts.admin title="Coupons">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('admin.coupons.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New coupon</a></x-slot:actions>
    <x-admin.table :heads="['Code', 'Discount', 'Used', 'Ends', 'Status', '']" :rows="$coupons" empty="No coupons yet.">
        @foreach ($coupons as $c)<tr><td><b class="font-medium">{{ $c->code }}</b><br><span class="text-muted">{{ $c->note }}</span></td><td>{{ match ($c->type) { CouponType::Percent => $c->value.'%', CouponType::Fixed => taka($c->value), CouponType::FreeDelivery => 'Free delivery' } }}@if ($c->min_subtotal)<br><span class="text-muted">from {{ taka($c->min_subtotal) }}</span>@endif</td><td>{{ $c->used_count }}{{ $c->usage_limit ? ' of '.$c->usage_limit : '' }}</td><td>{{ $c->ends_at?->format('j M Y, g:i A') ?? 'Never' }}</td><td><x-badge :tone="$c->is_active && ! $c->ends_at?->isPast() ? 'green' : 'gray'">{{ $c->ends_at?->isPast() ? 'Expired' : ($c->is_active ? 'On' : 'Off') }}</x-badge></td><td><div class="flex gap-2"><a class="btn btn-outline btn-small" href="{{ route('admin.coupons.edit', $c) }}">Edit</a><x-admin.delete :action="route('admin.coupons.destroy', $c)" question="Delete this coupon?" /></div></td></tr>@endforeach
    </x-admin.table>
</x-layouts.admin>

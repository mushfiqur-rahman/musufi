@props(['order'])
<ul class="divide-y divide-line">
    @foreach ($order->items as $item)
        <li class="flex justify-between gap-4 py-3">
            <div><p class="font-medium">{{ $item->product_name }}</p><p class="text-sm text-muted">{{ $item->variant_label }}, {{ taka($item->unit_price) }} × {{ num($item->qty) }}</p></div>
            <p class="font-medium">{{ taka($item->total()) }}</p>
        </li>
    @endforeach
</ul>
<dl class="space-y-1 border-t border-line pt-3">
    <div class="flex justify-between"><dt>{{ __('Subtotal') }}</dt><dd>{{ taka($order->subtotal) }}</dd></div>
    <div class="flex justify-between"><dt>{{ __('Delivery') }}</dt><dd>{{ $order->delivery_fee ? taka($order->delivery_fee) : __('Free') }}</dd></div>
    @if ($order->discount)<div class="flex justify-between text-green-800"><dt>{{ __('Discount') }} ({{ $order->coupon_code }})</dt><dd>-{{ taka($order->discount) }}</dd></div>@endif
    <div class="flex justify-between text-lg font-semibold"><dt>{{ __('Total') }}</dt><dd>{{ taka($order->total) }}</dd></div>
</dl>

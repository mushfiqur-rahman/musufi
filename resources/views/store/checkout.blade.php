<x-layouts.store :title="__('Checkout')" noindex>
    <div class="wrap pt-4">
        <h1 class="mb-6 text-2xl">{{ __('Checkout') }}</h1>
        @error('cart')<p role="alert" class="mb-4 rounded-lg border border-danger bg-red-50 px-4 py-3 text-danger">{{ $message }} <a class="underline" href="{{ route('cart') }}">{{ __('Your cart') }}</a></p>@enderror
        <form method="post" action="{{ route('checkout.store') }}" data-checkout="{{ route('checkout.quote') }}" class="grid items-start gap-6 lg:grid-cols-[1fr_24rem]">
            @csrf
            <div class="space-y-6">
                <section class="panel">
                    <h2 class="mb-4 text-lg">{{ __('Where should we send it?') }}</h2>
                    @if ($addresses->isNotEmpty())
                        <div class="mb-4 flex flex-wrap gap-2">
                            @foreach ($addresses as $a)<button type="button" class="btn btn-outline btn-small" data-address="{{ $a->toJson() }}"><i class="fa-solid fa-location-dot" aria-hidden="true"></i>{{ $a->label }}</button>@endforeach
                        </div>
                    @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-address-fields :$geo :from="$start" />
                        <p class="hidden rounded-lg bg-honey-100 p-3 text-honey-800 sm:col-span-2" data-area-error role="alert"></p>
                        <x-input name="email" type="email" wide="sm:col-span-2" :label="__('Email (optional)')" :hint="__('We send your order details here.')" :value="auth()->user()?->email" maxlength="255" autocomplete="email" />
                        <x-textarea name="note" wide="sm:col-span-2" rows="2" :label="__('Note for us (optional)')" maxlength="500" />
                    </div>
                    <div class="hidden" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
                </section>
                <section class="panel">
                    <h2 class="mb-4 text-lg">{{ __('How will you pay?') }}</h2>
                    <div class="space-y-3">
                        @foreach ($methods as $m)
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-line p-4 has-checked:border-green-700 has-checked:bg-green-50">
                                <input type="radio" name="payment_method" value="{{ $m->value }}" class="size-5 accent-green-700" @if ($m->method->needsReference()) data-needs-ref @endif @checked(old('payment_method', $methods[0]->value) === $m->value)>
                                <span class="font-medium">{{ $m->label }}</span>
                            </label>
                            @if ($m->method === App\Enums\PaymentMethod::Account)<p class="hidden px-2 text-sm" data-pay="{{ $m->value }}">{{ __('Send the total to :number, then write the transaction ID below.', ['number' => $m->number]) }}@if ($m->details)<br>{{ $m->details }}@endif</p>@elseif ($m->method->needsReference())<p class="hidden px-2 text-sm" data-pay="{{ $m->value }}">{{ __('Send the total to :number with "Send Money", then write the transaction ID below.', ['number' => num($m->number)]) }}</p>@elseif ($m->method->isOnline())<p class="hidden px-2 text-sm" data-pay="{{ $m->value }}">{{ __('After "Place order" we take you to :company, where you pay safely. We never see your card number or PIN.', ['company' => $m->method->company()]) }}</p>@endif
                        @endforeach
                        @error('payment_method')<p class="text-sm text-danger">{{ $message }}</p>@enderror
                        <div class="hidden" data-ref><x-input name="payment_ref" :label="__('Transaction ID')" maxlength="30" autocomplete="off" /></div>
                    </div>
                </section>
            </div>
            <aside class="panel lg:sticky lg:top-40">
                <h2 class="mb-2 text-lg">{{ __('Your order') }}</h2>
                <ul class="divide-y divide-line">
                    @foreach ($cart->lines() as $line)
                        <li class="flex justify-between gap-3 py-3"><span>{{ $line->variant->product->localName() }}<span class="block text-sm text-muted">{{ $line->variant->localLabel() }} × {{ num($line->qty) }}</span></span><span class="font-medium">{{ taka($line->total()) }}</span></li>
                    @endforeach
                </ul>
                <p class="mb-3 text-sm"><a class="link" href="{{ route('cart') }}">{{ __('Change the cart') }}</a></p>
                <label for="coupon" class="text-sm font-medium">{{ __('Coupon code') }}</label>
                <div class="mt-1 flex gap-2"><input id="coupon" name="coupon" value="{{ old('coupon') }}" maxlength="30" autocomplete="off" class="control uppercase"><button type="button" data-apply class="btn shrink-0 whitespace-nowrap btn-outline">{{ __('Apply') }}</button></div>
                <p class="mt-1 text-sm text-danger" data-coupon-error role="status">@error('coupon'){{ $message }}@enderror</p>
                <dl class="mt-4 space-y-2 border-t border-line pt-4" aria-live="polite">
                    <div class="flex justify-between"><dt>{{ __('Subtotal') }}</dt><dd data-subtotal>{{ taka($cart->subtotal()) }}</dd></div>
                    <div class="flex justify-between"><dt>{{ __('Delivery') }}</dt><dd data-delivery data-empty="{{ __('Choose your district') }}">{{ __('Choose your district') }}</dd></div>
                    <div class="flex hidden justify-between text-green-800" data-discount-row><dt>{{ __('Discount') }}</dt><dd data-discount></dd></div>
                    <div class="flex justify-between text-xl font-semibold"><dt>{{ __('Total') }}</dt><dd data-total>{{ taka($cart->subtotal()) }}</dd></div>
                </dl>
                <button class="btn btn-primary mt-4 w-full text-lg" data-place>{{ __('Place order') }}</button>
                <p class="mt-3 text-center text-sm text-muted">{{ __('We will call you to confirm before sending.') }}</p>
            </aside>
        </form>
    </div>
</x-layouts.store>

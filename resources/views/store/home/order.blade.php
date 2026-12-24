<section class="wrap mt-16 grid gap-x-16 gap-y-10 lg:grid-cols-2" aria-labelledby="how">
    <div>
        <h2 id="how" class="text-2xl sm:text-3xl">{{ $heading }}</h2>
        <ol class="mt-6 space-y-5">
            @foreach ([__('Choose a product and a size'), __('Give your name, mobile number and address. No account needed.'), __('We call you to confirm, then send it. Pay when it arrives.')] as $i => $step)
                <li class="flex items-center gap-4 text-lg"><span class="grid size-11 shrink-0 place-items-center rounded-full bg-green-700 font-semibold text-white">{{ num($i + 1) }}</span>{{ $step }}</li>
            @endforeach
        </ol>
    </div>
    <div>
        <h2 class="text-2xl sm:text-3xl">{{ __('How much is delivery?') }}</h2>
        <dl class="mt-4 divide-y divide-line border-b border-line">
            @foreach (App\Enums\DeliveryZone::cases() as $zone)
                <div class="flex items-center justify-between gap-4 py-3.5"><dt class="text-lg">{{ $zone->label() }}<span class="block text-sm text-muted">{{ $settings->get("delivery.{$zone->value}_days") }}</span></dt><dd class="text-2xl font-bold text-gur-700">{{ taka($settings->get("delivery.{$zone->value}_fee")) }}</dd></div>
            @endforeach
        </dl>
        @if ($settings->get('delivery.free_over'))<p class="mt-3 font-medium text-green-800">{{ __('Free delivery on orders over :amount', ['amount' => taka($settings->get('delivery.free_over'))]) }}</p>@endif
        <p class="mt-3 text-sm text-muted">{{ __('Some fresh food is only sent to nearby places. The product page says where.') }}</p>
    </div>
</section>

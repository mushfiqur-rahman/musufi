@php $pictures = $product->images; @endphp
<x-layouts.store :title="$product->meta_title ?: $product->localName()" :description="$product->meta_description ?: Str::limit((string) ($product->summary ?: $product->short), 160)" :image="$pictures->isNotEmpty() ? url($pictures->first()->url()) : null">
    <x-slot:head>
        @if ($ad)<meta name="ad-event" content="{{ json_encode($ad) }}">@endif
        <x-json-ld :data="$schema" />
        @if ($product->faq)<x-json-ld :data="app(App\Services\StructuredData::class)->questions($product->faq)" />@endif
    </x-slot:head>
    <div class="wrap pt-4" data-product>
        <x-breadcrumbs :items="[$product->category->localName() => route('category', $product->category), $product->localName() => route('products.show', $product)]" />
        <div class="grid gap-8 lg:grid-cols-2 lg:gap-12 2xl:grid-cols-[44rem_1fr]">
            <div>
                @if ($pictures->isNotEmpty())
                    <img data-main-photo src="{{ $pictures->first()->url() }}" alt="{{ $pictures->first()->alt ?: $product->localName() }}" class="aspect-square w-full rounded-xl object-cover" fetchpriority="high">
                    @if ($pictures->count() > 1)
                        <div class="mt-3 flex gap-2 overflow-x-auto p-1">
                            @foreach ($pictures as $p)<button type="button" data-photo="{{ $p->url() }}" aria-current="{{ $loop->first ? 'true' : 'false' }}" class="shrink-0 rounded-lg border-2 border-transparent aria-[current=true]:border-green-700" aria-label="{{ __('Photo :n', ['n' => num($loop->iteration)]) }}"><img src="{{ $p->url() }}" alt="" class="size-20 rounded-md object-cover"></button>@endforeach
                        </div>
                    @endif
                @else
                    <x-art :name="$product->art ?? 'jar'" class="aspect-square w-full rounded-2xl border-b-8 border-green-700 bg-green-100 p-10" />
                @endif
            </div>
            <div>
                @if ($product->badge)<span class="tag mb-2 bg-green-700 text-white">{{ $product->badge }}</span>@endif
                <h1 class="text-3xl sm:text-4xl">{{ $product->localName() }}</h1>
                @if ($reviewCount)<p class="mt-1 text-sm"><i class="fa-solid fa-star text-honey-400" aria-hidden="true"></i> {{ num($rating) }} <a class="link" href="#reviews">{{ __(':count reviews', ['count' => num($reviewCount)]) }}</a></p>@endif
                <p class="mt-4 flex flex-wrap items-center gap-3">
                    <span class="text-4xl font-bold text-gur-700" data-price>{{ taka($main->price) }}</span>
                    <s class="text-lg text-muted" data-old>{{ $main->amountOff() ? taka($main->compare_at) : '' }}</s>
                    <span data-saving @class(['tag bg-honey-400 text-ink', 'hidden' => ! $main->amountOff()])>{{ $main->amountOff() ? __('Save :amount', ['amount' => taka($main->amountOff())]) : '' }}</span>
                </p>
                @if ($product->summary)<p class="mt-4 max-w-[62ch] text-lg leading-relaxed">{{ $product->summary }}</p>
                <p class="mt-4 flex items-center gap-3 rounded-lg bg-green-100 px-4 py-3 font-medium"><i class="fa-solid fa-truck text-green-700" aria-hidden="true"></i>{{ $product->reach->reachText() }}</p>@endif

                <form method="post" action="{{ route('cart.store') }}" data-cart-form class="mt-6 space-y-5">
                    @csrf
                    <fieldset>
                        <legend class="mb-2 font-medium">{{ __('Size') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($product->activeVariants as $v)
                                <label class="cursor-pointer rounded-lg border border-line px-4 py-2 has-checked:border-green-700 has-checked:bg-green-50 has-checked:font-medium has-focus-visible:outline-3 has-focus-visible:outline-honey-400">
                                    <input type="radio" name="variant_id" value="{{ $v->id }}" class="sr-only" autocomplete="off" @checked($v->is($main))
                                        data-price="{{ taka($v->price) }}" data-old="{{ $v->amountOff() ? taka($v->compare_at) : '' }}" data-saving="{{ $v->amountOff() ? __('Save :amount', ['amount' => taka($v->amountOff())]) : '' }}" data-max="{{ $v->maxQty() }}">
                                    {{ $v->localLabel() }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="flex flex-wrap gap-3">
                        <div class="flex items-center rounded-lg border border-line">
                            <button type="button" data-step="-1" class="size-11" aria-label="{{ __('One less') }}"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                            <input data-qty name="qty" type="number" min="1" max="{{ max(1, $main->maxQty()) }}" value="1" class="w-12 [appearance:textfield] text-center" aria-label="{{ __('Quantity') }}">
                            <button type="button" data-step="1" class="size-11" aria-label="{{ __('One more') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                        </div>
                        <button data-buy class="btn btn-outline grow" @disabled(! $main->inStock())><i class="fa-solid fa-cart-plus" aria-hidden="true"></i>{{ __('Add to cart') }}</button>
                        <button data-buy name="buy_now" value="1" class="btn btn-primary grow" @disabled(! $main->inStock())>{{ __('Buy now') }}</button>
                    </div>
                    <p data-sold-out @class(['text-danger', 'hidden' => $main->inStock()])>{{ __('This size is out of stock.') }}</p>
                </form>
                <div class="mt-3 flex flex-wrap gap-x-6 gap-y-1">
                    <form method="post" action="{{ route('account.wishlist.toggle', $product) }}">@csrf<button class="link min-h-11"><i class="{{ $wished ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i> {{ $wished ? __('In your wishlist') : __('Add to wishlist') }}</button></form>
                    @if ($settings->get('contact.whatsapp'))<a class="link flex min-h-11 items-center gap-1" target="_blank" rel="noopener" href="{{ $settings->whatsappUrl(__('I would like to know about :name.', ['name' => $product->localName()]).' '.route('products.show', $product)) }}"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> {{ __('Ask on WhatsApp') }}</a>@endif
                </div>
                <ul class="mt-4 space-y-2 border-t border-line pt-4 text-sm">
                    @foreach (array_filter(App\Enums\DeliveryZone::cases(), $product->reach->covers(...)) as $zone)<li><i class="fa-solid fa-truck me-2 w-5 text-green-700" aria-hidden="true"></i>{{ $zone->label() }}: {{ taka($settings->get("delivery.{$zone->value}_fee")) }}, {{ $settings->get("delivery.{$zone->value}_days") }}</li>@endforeach
                    @if ($product->category->policy)<li><i class="fa-solid fa-shield-halved me-2 w-5 text-green-700" aria-hidden="true"></i>{{ $product->category->policy }}</li>@endif
                </ul>
            </div>
        </div>

        <div class="mt-10 grid gap-10 lg:grid-cols-[1fr_22rem]">
            <div class="space-y-10">
                <section>
                    <h2 class="mb-4 text-xl">{{ __('How much is :name?', ['name' => $product->localName()]) }}</h2>
                    <table class="w-full rounded-xl border border-line bg-white">
                        <thead class="text-left text-sm text-muted"><tr><th scope="col" class="px-4 py-2 font-normal">{{ __('Size') }}</th><th scope="col" class="px-4 py-2 font-normal">{{ __('Price') }}</th></tr></thead>
                        <tbody>@foreach ($product->activeVariants as $v)<tr class="border-t border-line"><th scope="row" class="px-4 py-3 text-left font-medium">{{ $v->localLabel() }}</th><td class="px-4 py-3 font-semibold text-green-800">{{ taka($v->price) }}@unless ($v->inStock()) <span class="text-sm font-normal text-danger">{{ __('Out of stock') }}</span>@endunless</td></tr>@endforeach</tbody>
                    </table>
                </section>
                @if ($product->sections)
                    <section class="space-y-6">@foreach ($product->sections as $s)<div><h2 class="text-xl">{{ $s['q'] }}</h2><p class="mt-2 leading-relaxed text-muted">{{ $s['a'] }}</p></div>@endforeach</section>
                @endif
                @if ($product->faq)<section><h2 class="mb-4 text-xl">{{ __('Questions and answers') }}</h2><x-faq :items="$product->faq" /></section>@endif
                <section id="reviews">
                    <h2 class="mb-4 text-xl">{{ __('Reviews') }}</h2>
                    @forelse ($reviews as $review)
                        <article class="border-b border-line py-4">
                            <p class="font-medium">{{ $review->user->name }} <x-stars :rating="$review->rating" class="ml-2" /></p>
                            <p class="mt-1">{{ $review->body }}</p>
                            @if ($review->reply)<p class="mt-2 rounded-lg bg-green-50 p-3 text-sm"><b>{{ config('app.name') }}:</b> {{ $review->reply }}</p>@endif
                        </article>
                    @empty
                        <p class="text-muted">{{ __('No reviews yet. Customers can review a product after it is delivered.') }}</p>
                    @endforelse
                    @if ($canReview)
                        <form method="post" action="{{ route('account.reviews.store', $product) }}" class="panel mt-6 space-y-4">
                            @csrf
                            <h3 class="font-semibold">{{ __('Write a review') }}</h3>
                            <x-select name="rating" :label="__('Rating')" :options="[5 => '5 ★', 4 => '4 ★', 3 => '3 ★', 2 => '2 ★', 1 => '1 ★']" required />
                            <x-textarea name="body" :label="__('Your review')" required maxlength="1000" />
                            <button class="btn btn-primary">{{ __('Send review') }}</button>
                        </form>
                    @endif
                </section>
            </div>
            @if ($product->facts)
                <aside><div class="panel"><h2 class="mb-3 text-lg">{{ __('Product details') }}</h2><dl class="divide-y divide-line text-sm">@foreach ($product->facts as $f)<div class="py-2"><dt class="text-muted">{{ $f['label'] }}</dt><dd class="font-medium">{{ $f['value'] }}</dd></div>@endforeach</dl></div></aside>
            @endif
        </div>
        @if ($related->isNotEmpty())<section class="mt-12"><h2 class="mb-6 text-2xl">{{ __('You may also like') }}</h2><x-product-grid :products="$related" /></section>@endif
    </div>
</x-layouts.store>

@props(['title' => null, 'description' => null, 'noindex' => false, 'image' => null, 'type' => 'website'])
@php
    $phone = $settings->phone();
    // Filters and sizes belong to the page without them. Later pages of a list are pages of their own.
    $address = url()->current().(request()->integer('page') > 1 ? '?page='.request()->integer('page') : '');
@endphp
<x-layouts.base :$title :$description :$noindex script="resources/js/store.js">
    <x-slot:head>
        @if ($settings->get('seo.google'))<meta name="google-site-verification" content="{{ $settings->get('seo.google') }}">@endif
        @if ($settings->get('seo.bing'))<meta name="msvalidate.01" content="{{ $settings->get('seo.bing') }}">@endif
        @if ($pixel)<meta name="fb-pixel" content="{{ $pixel }}">@endif
        <meta property="og:type" content="{{ $type }}">
        <meta property="og:locale" content="{{ app()->getLocale() === 'bn' ? 'bn_BD' : 'en_US' }}">
        <meta property="og:image" content="{{ $image ?? $settings->shareUrl() }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ $title ?? config('app.name').' | '.$settings->title() }}">
        @if ($description)<meta property="og:description" content="{{ $description }}">@endif
        <meta property="og:url" content="{{ $address }}">
        <link rel="canonical" href="{{ $address }}">
        {{ $head ?? '' }}
    </x-slot:head>
    <body class="flex min-h-screen flex-col bg-white" data-cart-url="{{ route('cart.drawer') }}" data-cart-add="{{ route('cart.store') }}" data-agent-url="{{ route('mcp') }}" data-agent-tools="{{ json_encode(App\Mcp\ShopServer::toolList(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-3">{{ __('Skip to content') }}</a>

        @if ($settings->get('announcement.active'))
            <p class="bg-honey-400 px-4 py-2 text-center text-sm font-medium">{{ $settings->get('announcement.text') }}</p>
        @endif

        <header class="sticky top-0 z-30 bg-white">
            <div class="wrap flex flex-wrap items-center gap-x-2 gap-y-2 py-3 sm:gap-x-4 lg:grid lg:grid-cols-[1fr_minmax(0,35rem)_1fr] lg:gap-x-6 lg:py-4">
                <button type="button" class="grid size-11 place-items-center rounded-lg text-xl hover:bg-green-50 lg:hidden" data-open="menu" aria-label="{{ __('Menu') }}"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                <x-logo />
                <form action="{{ route('products.index') }}" role="search" class="relative order-last w-full lg:order-none">
                    <input type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" maxlength="80" aria-label="{{ __('Search products') }}" placeholder="{{ __('Search in...') }}" class="control h-12 rounded-full border-2 border-green-700 pr-14 pl-5 lg:text-lg">
                    <button class="absolute inset-y-1 right-1 grid w-12 place-items-center rounded-full bg-green-700 text-white hover:bg-green-800" aria-label="{{ __('Search') }}"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
                </form>
                <nav class="ml-auto flex items-center gap-1 text-xs lg:-mr-2 xl:text-sm xl:gap-3 2xl:text-base" aria-label="{{ __('Your shopping') }}">
                    @foreach ([
                        [route('track'), 'fa-regular fa-map', __('Track order'), 'hidden sm:flex'],
                        [auth()->user()?->isStaff() ? route('admin.dashboard') : route('account.dashboard'), 'fa-regular fa-user', auth()->check() ? (auth()->user()->isStaff() ? __('Admin') : __('My account')) : __('Sign in'), 'flex'],
                        [route('account.wishlist'), 'fa-regular fa-heart', __('Wishlist'), 'hidden sm:flex'],
                    ] as [$url, $icon, $text, $show])
                        <a href="{{ $url }}" class="{{ $show }} min-w-11 flex-col items-center gap-1 rounded-lg p-2 hover:bg-green-50"><i class="{{ $icon }} text-xl lg:text-2xl" aria-hidden="true"></i><span class="sr-only sm:not-sr-only sm:whitespace-nowrap">{{ $text }}</span></a>
                    @endforeach
                    <a href="{{ route('cart') }}" data-open="cart-drawer" class="relative flex min-w-11 flex-col items-center gap-1 rounded-lg p-2 hover:bg-green-50">
                        <i class="fa-solid fa-cart-shopping text-xl lg:text-2xl" aria-hidden="true"></i><span class="sr-only sm:not-sr-only sm:whitespace-nowrap">{{ __('Cart') }}</span>
                        <span data-cart-count class="absolute top-0 right-1 grid h-5 min-w-5 place-items-center rounded-full bg-honey-400 px-1 text-xs font-semibold">{{ num($cart->count()) }}</span>
                    </a>
                    <button type="button" data-open="menu" class="hidden min-w-11 flex-col items-center gap-1 rounded-lg p-2 hover:bg-green-50 lg:flex"><i class="fa-solid fa-bars-staggered text-2xl" aria-hidden="true"></i>{{ __('More') }}</button>
                </nav>
            </div>
            <nav class="hidden bg-green-700 text-white lg:block" aria-label="{{ __('Main menu') }}">
                <ul class="wrap flex flex-wrap items-center gap-x-7 2xl:gap-x-10 2xl:text-lg">
                    <li><a class="menu-link font-medium" href="{{ route('products.index') }}" @if (request()->fullUrlIs(route('products.index'))) aria-current="page" @endif>{{ __('All products') }}</a></li>
                    @foreach ($menuCategories as $c)
                        <li><a class="menu-link font-medium" href="{{ route('category', $c) }}" @if (request()->url() === route('category', $c)) aria-current="page" @endif>{{ $c->localName() }}</a></li>
                    @endforeach
                    @foreach ($menuLinks as $link)
                        <li @class(['ml-auto' => $loop->first])><a class="menu-link" href="{{ url($link['url']) }}" @if (request()->url() === url($link['url'])) aria-current="page" @endif>{{ $link['text'] }}</a></li>
                    @endforeach
                    @if (count(config('shop.locales')) > 1)<li><x-language-switch /></li>@endif
                </ul>
            </nav>
            {{-- On a large screen the thread runs along the lower edge of the green menu. --}}
            <div class="stitch lg:h-3.5 lg:border-b-6 lg:border-green-700 lg:bg-green-700 lg:text-green-200" aria-hidden="true"></div>
        </header>

        <main id="main" class="grow">
            <div class="wrap pt-4 empty:hidden"><x-flash /></div>
            {{ $slot }}
        </main>

        <footer class="mt-16 bg-green-950 text-green-100">
            <div class="wrap grid gap-x-8 gap-y-10 py-12 sm:grid-cols-2 lg:py-16 lg:grid-cols-4">
                <div class="space-y-4">
                    <x-logo light />
                    @if ($settings->get('brand.footer'))<p class="max-w-xs text-sm leading-relaxed">{{ $settings->get('brand.footer') }}</p>@endif
                    @if ($settings->get('contact.dbid'))<p class="text-sm">DBID: {{ $settings->get('contact.dbid') }}</p>@endif
                    @if ($settings->get('contact.trade_licence'))<p class="text-sm">{{ __('Trade licence') }}: {{ $settings->get('contact.trade_licence') }}</p>@endif
                </div>
                <div>
                    <h2 class="mb-4 text-white">{{ __('Shop') }}</h2>
                    <ul class="space-y-3 text-sm">
                        @foreach ($menuCategories as $c)<li><a class="hover:underline" href="{{ route('category', $c) }}">{{ $c->localName() }}</a></li>@endforeach
                        <li><a class="hover:underline" href="{{ route('products.index', ['offer' => 1]) }}">{{ __('Offers') }}</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="mb-4 text-white">{{ __('Help') }}</h2>
                    <ul class="space-y-3 text-sm">
                        <li><a class="hover:underline" href="{{ route('track') }}">{{ __('Track order') }}</a></li>
                        <li><a class="hover:underline" href="{{ route('faq') }}">{{ __('FAQ') }}</a></li>
                        <li><a class="hover:underline" href="{{ route('contact') }}">{{ __('Contact us') }}</a></li>
                        <li><a class="hover:underline" href="{{ route('blog') }}">{{ __('Blog') }}</a></li>
                        @foreach ($footerPages as $p)<li><a class="hover:underline" href="{{ route('page', $p) }}">{{ $p->title }}</a></li>@endforeach
                        @if ($hasAds)<li><form method="post" action="{{ route('cookie-choice') }}">@csrf<button name="choice" value="ask" class="hover:underline">{{ __('Cookie choice') }}</button></form></li>@endif
                    </ul>
                </div>
                <div>
                    <h2 class="mb-4 text-white">{{ __('Contact') }}</h2>
                    {{-- The space beside an icon is a gap: a browser that translates the page drops a typed space. --}}
                    <ul class="space-y-3 text-sm">
                        @foreach ([
                            ['fa-solid fa-phone', $phone ? num($phone) : null, 'tel:'.$phone],
                            ['fa-brands fa-whatsapp', $settings->get('contact.whatsapp') ? __('Message us on WhatsApp') : null, $settings->whatsappUrl()],
                            ['fa-brands fa-facebook', $settings->get('contact.facebook') ? __('Facebook page') : null, $settings->get('contact.facebook')],
                            ['fa-solid fa-location-dot', $settings->get('contact.address'), null],
                            ['fa-regular fa-clock', $settings->get('contact.hours'), null],
                        ] as [$icon, $text, $link])
                            @if ($text)
                                <li class="flex items-start gap-3">
                                    <i class="{{ $icon }} mt-0.5 w-5 shrink-0 text-center text-base" aria-hidden="true"></i>
                                    @if ($link)<a class="hover:underline" href="{{ $link }}" @if (str_starts_with($link, 'http')) target="_blank" rel="noopener" @endif>{{ $text }}</a>@else<span>{{ $text }}</span>@endif
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </div>
            <p class="border-t border-white/10 py-4 text-center text-sm">© {{ num(date('Y')) }} {{ config('app.name') }}</p>
        </footer>

        @if ($settings->get('contact.whatsapp'))
            <a href="{{ $settings->whatsappUrl() }}" target="_blank" rel="noopener" class="fixed right-4 bottom-4 z-20 grid size-14 place-items-center rounded-full bg-[#128c4a] text-3xl text-white shadow-lg" aria-label="{{ __('Message us on WhatsApp') }}"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i></a>
        @endif

        @unless (request()->routeIs('cart', 'checkout*'))@include('store.partials.cart-tab')@endunless

        <dialog id="cart-drawer" class="m-0 ml-auto h-dvh max-h-none w-full max-w-md bg-white backdrop:bg-black/50" aria-label="{{ __('Your cart') }}">
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between border-b border-line p-4">
                    <h2 class="text-lg">{{ __('Your cart') }}</h2>
                    <button type="button" data-close class="grid size-10 place-items-center rounded-lg hover:bg-green-50" aria-label="{{ __('Close') }}"><i class="fa-solid fa-xmark text-xl" aria-hidden="true"></i></button>
                </div>
                <div class="grow overflow-y-auto p-4" data-cart-lines>@include('store.partials.cart-lines')</div>
                <div class="space-y-3 border-t border-line p-4">
                    <p class="flex justify-between text-lg font-semibold"><span>{{ __('Subtotal') }}</span><span data-cart-subtotal>{{ taka($cart->subtotal()) }}</span></p>
                    <a href="{{ route('checkout') }}" class="btn btn-primary w-full">{{ __('Go to checkout') }}</a>
                    <button type="button" data-close class="btn btn-outline w-full">{{ __('Keep shopping') }}</button>
                </div>
            </div>
        </dialog>

        <dialog id="menu" class="m-0 h-dvh max-h-none w-72 bg-white lg:ml-auto lg:w-80 backdrop:bg-black/50" aria-label="{{ __('Menu') }}">
            <div class="flex h-full flex-col overflow-y-auto p-4">
                <div class="mb-4 flex items-center justify-between"><x-logo /><button type="button" data-close class="grid size-10 place-items-center" aria-label="{{ __('Close') }}"><i class="fa-solid fa-xmark text-xl" aria-hidden="true"></i></button></div>
                <ul class="divide-y divide-line">
                    <li><a class="block py-3" href="{{ route('products.index') }}">{{ __('All products') }}</a></li>
                    @foreach ($menuCategories as $c)<li><a class="block py-3" href="{{ route('category', $c) }}">{{ $c->localName() }}</a></li>@endforeach
                    <li><a class="block py-3" href="{{ route('products.index', ['offer' => 1]) }}">{{ __('Offers') }}</a></li>
                    <li><a class="block py-3" href="{{ route('track') }}">{{ __('Track order') }}</a></li>
                    <li><a class="block py-3" href="{{ route('account.wishlist') }}">{{ __('Wishlist') }}</a></li>
                    @foreach ($menuLinks as $link)<li><a class="block py-3" href="{{ url($link['url']) }}">{{ $link['text'] }}</a></li>@endforeach
                    @if ($phone)<li><a class="block py-3" href="tel:{{ $phone }}"><i class="fa-solid fa-phone text-green-800" aria-hidden="true"></i> {{ num($phone) }}</a></li>@endif
                </ul>
                <x-language-switch class="mt-4" />
            </div>
        </dialog>

        @if ($askAboutAds)@include('store.partials.cookie-choice')@endif

        <p data-toast role="status" class="fixed bottom-6 left-1/2 z-50 hidden -translate-x-1/2 rounded-lg bg-ink px-5 py-3 text-white shadow-lg"></p>
    </body>
</x-layouts.base>

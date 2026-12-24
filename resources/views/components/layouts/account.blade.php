@props(['title'])
<x-layouts.store :$title noindex>
    <div class="wrap grid items-start gap-6 pt-4 lg:grid-cols-[15rem_1fr]">
        <aside class="panel p-2">
            <p class="hidden px-3 py-2 font-semibold lg:block">{{ auth()->user()->name }}</p>
            <nav class="flex overflow-x-auto lg:block" aria-label="{{ __('My account') }}">
                @foreach ([
                    ['account.dashboard', 'fa-gauge', __('Overview')],
                    ['account.orders.index', 'fa-box', __('My orders')],
                    ['account.addresses.index', 'fa-location-dot', __('Addresses')],
                    ['account.wishlist', 'fa-heart', __('Wishlist')],
                    ['account.profile', 'fa-user', __('Profile')],
                    ['account.security', 'fa-lock', __('Password and security')],
                ] as [$route, $icon, $text])
                    @php $active = request()->routeIs(Str::replaceEnd('.index', '.*', $route)); @endphp
                    <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 whitespace-nowrap hover:bg-green-50 aria-[current=page]:bg-green-700 aria-[current=page]:text-white"><i class="fa-solid {{ $icon }} w-5 text-center" aria-hidden="true"></i>{{ $text }}</a>
                @endforeach
                <form method="post" action="{{ route('logout') }}">@csrf<button class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 whitespace-nowrap hover:bg-green-50"><i class="fa-solid fa-right-from-bracket w-5 text-center" aria-hidden="true"></i>{{ __('Sign out') }}</button></form>
            </nav>
        </aside>
        <div class="min-w-0"><h1 class="mb-4 text-2xl">{{ $title }}</h1>{{ $slot }}</div>
    </div>
</x-layouts.store>

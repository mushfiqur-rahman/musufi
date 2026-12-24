{{-- One button for each other language in config/shop.php. With one language there is nothing to show. --}}
@foreach (Arr::except(config('shop.locales'), app()->getLocale()) as $code => $language)
    <form method="post" action="{{ route('locale', $code) }}" {{ $attributes }}>
        @csrf
        <button class="flex min-h-11 items-center gap-2" lang="{{ $code }}"><i class="fa-solid fa-language" aria-hidden="true"></i>{{ $language }}</button>
    </form>
@endforeach

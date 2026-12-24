{{-- Facebook's cookies are only used after "Allow". See App\Services\AdTracking. --}}
<section class="fixed inset-x-4 bottom-4 z-30 rounded-xl border border-line bg-white p-4 shadow-lg sm:right-auto sm:max-w-md" aria-label="{{ __('Cookie choice') }}">
    <p class="text-sm">{{ __('May we use Facebook cookies to see which ads bring people here? The shop works the same if you say no.') }} <a class="link" href="{{ url('/page/privacy') }}">{{ __('Privacy') }}</a></p>
    <form method="post" action="{{ route('cookie-choice') }}" class="mt-3 grid grid-cols-2 gap-2">
        @csrf
        <button name="choice" value="no" class="btn btn-outline">{{ __('No, thanks') }}</button>
        <button name="choice" value="yes" class="btn btn-outline">{{ __('Allow') }}</button>
    </form>
</section>

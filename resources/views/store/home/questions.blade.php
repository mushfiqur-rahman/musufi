<section class="wrap mt-16 grid gap-x-16 gap-y-6 lg:grid-cols-[1fr_2fr]" aria-labelledby="questions">
    <div><h2 id="questions" class="text-2xl sm:text-3xl">{{ $heading }}</h2><p class="mt-3"><a class="link underline" href="{{ route('faq') }}">{{ __('See all questions') }}</a></p></div>
    <x-faq :items="$answers" />
</section>

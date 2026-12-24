@if ($settings->get('story.title') && $settings->get('story.text'))
    <section class="mt-16 bg-green-100" aria-labelledby="story">
        <div class="stitch" aria-hidden="true"></div>
        <div class="wrap grid items-center gap-8 py-10 sm:py-14 lg:grid-cols-[1.3fr_1fr]">
            <div>
                <h2 id="story" class="text-2xl sm:text-4xl sm:leading-snug">{{ $settings->get('story.title') }}</h2>
                <p class="mt-4 max-w-[62ch] text-lg leading-loose">{{ $settings->get('story.text') }}</p>
                @if ($settings->get('story.button') && $settings->get('story.url'))<a class="btn btn-primary mt-6" href="{{ url($settings->get('story.url')) }}">{{ $settings->get('story.button') }}</a>@endif
            </div>
            <div class="flex items-end justify-center" aria-hidden="true">
                <x-art name="gur" class="-mr-6 w-2/5 max-w-56" /><x-art name="sandesh" class="z-10 w-2/5 max-w-56" /><x-art name="pitha" class="-ml-6 w-2/5 max-w-56" />
            </div>
        </div>
        <div class="stitch" aria-hidden="true"></div>
    </section>
@endif

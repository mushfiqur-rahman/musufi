{{-- Newest approved reviews. Without one there is an invitation, so the shop never shows made-up praise. --}}
<section class="mt-16 bg-green-50 last:-mb-16 py-12 lg:py-16" aria-labelledby="testimonials" data-slider data-auto="7000">
    <div class="wrap">
        @if ($testimonials->isEmpty())
            <div class="flex flex-wrap items-center justify-between gap-x-10 gap-y-5">
                <div class="max-w-[60ch]">
                    <h2 id="testimonials" class="text-2xl sm:text-3xl">{{ $heading }}</h2>
                    <p class="mt-3 leading-relaxed">{{ __('No reviews yet. Yours can be the first: sign in after delivery and write it on the page of the product.') }}</p>
                </div>
                <a class="btn btn-primary" href="{{ route('products.index') }}">{{ __('See all products') }}</a>
            </div>
        @else
            <div class="mb-6 flex min-h-11 items-center justify-between gap-4">
                <h2 id="testimonials" class="text-2xl sm:text-3xl">{{ $heading }}</h2>
                <div class="flex shrink-0 gap-2" data-slider-buttons>
                    <button type="button" class="grid size-11 place-items-center rounded-full border border-line bg-white text-sm text-green-800 hover:bg-green-100" data-pause aria-pressed="false" aria-label="{{ __('Stop the slides') }}"><i class="fa-solid fa-pause" aria-hidden="true"></i></button>
                    <button type="button" data-move="-1" class="hidden size-11 place-items-center rounded-full bg-green-700 text-white hover:bg-green-800 sm:grid" aria-label="{{ __('Previous') }}"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
                    <button type="button" data-move="1" class="hidden size-11 place-items-center rounded-full bg-green-700 text-white hover:bg-green-800 sm:grid" aria-label="{{ __('Next') }}"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
                </div>
            </div>
            <ul class="slider gap-4" tabindex="0" aria-labelledby="testimonials">
                @foreach ($testimonials as $review)
                    <li class="flex w-[88%] flex-col rounded-xl bg-white p-5 sm:w-[calc((100%-1rem)/2)] lg:w-[calc((100%-2rem)/3)] lg:p-6 2xl:w-[calc((100%-3rem)/4)]">
                        <x-stars :rating="$review->rating" class="text-base" />
                        <blockquote class="mt-3 mb-5 line-clamp-6 leading-relaxed break-words">{{ $review->body }}</blockquote>
                        <div class="mt-auto flex items-center gap-3 border-t border-line pt-4">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-green-100 font-semibold text-green-800" aria-hidden="true">{{ Str::upper(Str::substr($review->user->name, 0, 1)) }}</span>
                            <p class="min-w-0"><b class="block truncate font-semibold">{{ $review->user->name }}</b><a class="block truncate text-sm text-muted hover:underline" href="{{ route('products.show', $review->product) }}#reviews">{{ $review->product->localName() }}</a></p>
                        </div>
                    </li>
                @endforeach
            </ul>
            <x-slider-dots class="mt-6 justify-center" />
        @endif
    </div>
</section>

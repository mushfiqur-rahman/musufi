<x-layouts.store :title="__('Questions and answers')" :description="__('Answers about ordering, delivery charges, payment, returns and your account at :shop.', ['shop' => config('app.name')])">
    <x-slot:head><x-json-ld :data="$schema" /></x-slot:head>
    <div class="wrap pt-4">
        <x-breadcrumbs :items="[__('Questions and answers') => route('faq')]" />
        <div class="mb-8">
            <h1 class="text-3xl">{{ __('Questions and answers') }}</h1>
            <p class="mt-2 text-muted">{{ __('Everything people ask us before and after they order.') }}</p>
        </div>
        <div class="grid items-start gap-8 lg:grid-cols-[16rem_1fr] xl:gap-12">
            <nav class="lg:sticky lg:top-44" aria-label="{{ __('Topics') }}">
                <ul class="flex flex-wrap gap-2 lg:flex-col">
                    @foreach ($topics as $topic => $items)
                        <li><a class="block rounded-lg border border-line bg-white px-4 py-2.5 font-medium hover:border-green-700 hover:text-green-800" href="#{{ $topic }}">{{ App\Enums\FaqTopic::from($topic)->label() }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <div class="space-y-10">
                @foreach ($topics as $topic => $items)
                    <section id="{{ $topic }}" class="scroll-mt-44" aria-labelledby="{{ $topic }}-title">
                        <h2 id="{{ $topic }}-title" class="mb-4 text-xl">{{ App\Enums\FaqTopic::from($topic)->label() }}</h2>
                        <x-faq :items="$items" />
                    </section>
                @endforeach
                <section class="rounded-xl bg-green-950 p-6 text-white sm:p-8">
                    <h2 class="text-xl">{{ __('Did not find your answer?') }}</h2>
                    @if ($settings->get('contact.hours'))<p class="mt-1 text-green-100">{{ __('Call or message us, :hours.', ['hours' => $settings->get('contact.hours')]) }}</p>@endif
                    <div class="mt-5 flex flex-wrap gap-3">
                        @if ($settings->phone())<a class="btn btn-honey" href="tel:{{ $settings->phone() }}"><i class="fa-solid fa-phone" aria-hidden="true"></i>{{ num($settings->phone()) }}</a>@else<a class="btn btn-honey" href="{{ route('contact') }}">{{ __('Contact us') }}</a>@endif
                        @if ($settings->get('contact.whatsapp'))<a class="btn btn-outline" href="{{ $settings->whatsappUrl() }}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i>{{ __('Message us on WhatsApp') }}</a>@endif
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-layouts.store>

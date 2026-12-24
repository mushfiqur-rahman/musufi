@php
    $offer = $filters['offer'];
    $page = $products->currentPage() > 1 ? ', '.__('page :n', ['n' => num($products->currentPage())]) : '';
    $heading = $category?->localName() ?? (filled($filters['q'] ?? null) ? __('Results for ":term"', ['term' => $filters['q']]) : ($offer ? __('Offers') : __('All products')));
@endphp
<x-layouts.store :title="($category ? __(':name: price and online order', ['name' => $heading]) : $heading).$page" :description="$category?->intro ? Str::limit($category->intro, 160) : __('Prices of sweets, bakery, homemade and natural food from Jashore. Order online and pay when it arrives.')" :noindex="filled($filters['q'] ?? null)">
    <x-slot:head>
        @if ($products->isNotEmpty())<x-json-ld :data="$data->productList($heading, $products->getCollection())" />@endif
        @if ($category?->faq)<x-json-ld :data="$data->questions($category->faq)" />@endif
    </x-slot:head>
    <div class="wrap pt-6">
        <x-breadcrumbs :items="[$heading => url()->current()]" />
        <h1 class="text-3xl sm:text-4xl">{{ $heading }}</h1>
        @if ($category?->intro)<p class="mt-2 max-w-3xl leading-relaxed text-muted">{{ $category->intro }}</p>@endif

        <div class="mt-8 grid gap-6 lg:grid-cols-[16rem_1fr] lg:gap-10">
            <aside>
                {{-- On a phone the boxes are closed until this is pressed. --}}
                <details class="peer panel lg:hidden"><summary class="font-medium"><i class="fa-solid fa-sliders" aria-hidden="true"></i> {{ __('Filter') }}</summary></details>
                <div class="hidden peer-open:mt-4 peer-open:block lg:block">@include('store.partials.filters')</div>
            </aside>
            <div class="min-w-0">
                <div class="mb-6 flex flex-wrap items-center gap-3">
                    <p class="mr-auto w-full text-muted sm:w-auto">{{ __('Products found: :count', ['count' => num($products->total())]) }}</p>
                    <label class="flex grow items-center gap-3 font-medium sm:grow-0"><span class="whitespace-nowrap">{{ __('Sort by') }}:</span>
                        <select name="sort" form="filters" class="control font-normal" data-auto-submit>
                            @foreach ($sorts as $key => $text)<option value="{{ $key === 'popular' ? '' : $key }}" @selected(($filters['sort'] ?? 'popular') === $key)>{{ __($text) }}</option>@endforeach
                        </select>
                    </label>
                    <select name="per_page" form="filters" class="control hidden w-auto sm:block" aria-label="{{ __('Products on a page') }}" data-auto-submit>
                        <option value="">{{ __('Default') }}</option>
                        @foreach ($pageSizes as $size)<option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 0) === $size)>{{ __('Show :count', ['count' => num($size)]) }}</option>@endforeach
                    </select>
                </div>

                @if ($products->isEmpty())
                    <div class="panel py-16 text-center">
                        <p class="mb-4">{{ ($filters['show'] ?? null) === 'combos' ? __('There are no combos here yet.') : __('Nothing matches. Try another word or remove a filter.') }}</p>
                        <a class="btn btn-primary" href="{{ route('products.index') }}">{{ __('See all products') }}</a>
                    </div>
                @else
                    <h2 class="sr-only">{{ __('Products') }}</h2>
                    <x-product-grid :$products class="lg:grid-cols-3 xl:grid-cols-4 min-[1800px]:grid-cols-6" />
                    <div class="mt-12">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
        @if ($category?->faq)
            <section class="mt-16"><h2 class="mb-6 text-2xl">{{ __('Questions and answers') }}</h2><x-faq :items="$category->faq" /></section>
        @endif
    </div>
</x-layouts.store>

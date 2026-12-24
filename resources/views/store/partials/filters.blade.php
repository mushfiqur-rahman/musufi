{{-- The boxes beside the products. The sort bar above the products belongs to the same form, by its id. --}}
<form id="filters" action="{{ url()->current() }}" class="space-y-4" data-filters>
    @if (filled($filters['q'] ?? null))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
    <x-filter-box :title="__('Show')">
        @foreach (['' => __('All'), 'products' => __('Products'), 'combos' => __('Combos')] as $value => $text)
            <label class="flex min-h-10 items-center gap-3 has-checked:font-semibold has-checked:text-green-800"><input type="radio" name="show" value="{{ $value }}" class="size-5 accent-green-700" data-auto-submit @checked(($filters['show'] ?? '') === $value)> {{ $text }}</label>
        @endforeach
    </x-filter-box>
    @if ($highest)
        <x-filter-box :title="__('Price range')">
            <div data-price-range>
                <p class="flex justify-between font-medium"><output data-from>{{ taka($filters['min'] ?? 0) }}</output><output data-to>{{ taka($filters['max'] ?? $highest) }}</output></p>
                <div class="price-range mt-3">
                    <input type="range" name="min" min="0" max="{{ $highest }}" step="10" value="{{ $filters['min'] ?? 0 }}" aria-label="{{ __('Lowest price') }}">
                    <input type="range" name="max" min="0" max="{{ $highest }}" step="10" value="{{ $filters['max'] ?? $highest }}" aria-label="{{ __('Highest price') }}">
                </div>
            </div>
        </x-filter-box>
    @endif
    <x-filter-box :title="__('Availability')">
        <label class="flex min-h-10 items-center gap-3"><input type="checkbox" name="stock" value="1" class="size-5 accent-green-700" data-auto-submit @checked($filters['stock'] ?? false)> {{ __('In stock only') }}</label>
    </x-filter-box>
    <x-filter-box :title="__('Categories')">
        <ul>
            <li><a class="flex min-h-10 items-center hover:text-green-800 aria-[current=page]:font-semibold aria-[current=page]:text-green-800" href="{{ route('products.index') }}" @if (! $category) aria-current="page" @endif>{{ __('All products') }}</a></li>
            @foreach ($categories as $c)
                <li><a class="flex min-h-10 items-center hover:text-green-800 aria-[current=page]:font-semibold aria-[current=page]:text-green-800" href="{{ route('category', $c) }}" @if ($category?->is($c)) aria-current="page" @endif>{{ $c->localName() }}</a></li>
            @endforeach
        </ul>
    </x-filter-box>
    <noscript><button class="btn btn-primary w-full">{{ __('Show products') }}</button></noscript>
</form>

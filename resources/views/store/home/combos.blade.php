@if ($combos->isNotEmpty())
    <section class="mt-16 bg-honey-100 py-10 sm:py-14" aria-labelledby="combos">
        <div class="wrap">
            <x-section-heading id="combos" :title="$heading" :href="route('products.index', ['show' => 'combos'])" :more="__('View all combos')" />
            <div class="grid gap-6 lg:grid-cols-2 lg:gap-x-10">@foreach ($combos->take(4) as $product)<x-product-card-wide :$product />@endforeach</div>
        </div>
    </section>
@endif

@if ($topSelling->isNotEmpty())
    <section class="wrap mt-16" aria-labelledby="top">
        <x-section-heading id="top" :title="$heading" />
        <div class="grid gap-6 lg:grid-cols-2 lg:gap-x-10 2xl:grid-cols-4">@foreach ($topSelling as $product)<x-product-card-wide :$product />@endforeach</div>
    </section>
@endif

<section class="wrap mt-16" aria-labelledby="shelf-{{ $shelf->id }}">
    <x-section-heading id="shelf-{{ $shelf->id }}" :title="$shelf->localName()" :href="route('category', $shelf)" />
    <x-product-slider :products="$shelf->products" labelledby="shelf-{{ $shelf->id }}" />
</section>

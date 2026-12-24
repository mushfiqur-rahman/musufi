@if ($forYou->isNotEmpty())
    <section class="wrap mt-16" aria-labelledby="for-you">
        <x-section-heading id="for-you" :title="$heading" :href="route('products.index')" :more="__('View all products')" />
        <div @class(['grid grid-cols-2 gap-x-3 gap-y-8 sm:grid-cols-3 sm:gap-x-4 lg:grid-cols-4', 'xl:grid-cols-5 min-[1800px]:grid-cols-6' => $forYou->count() > 4])>@include('store.partials.just-for-you', ['products' => $forYou])</div>
    </section>
@endif

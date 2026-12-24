@php
    $sizes = array_values((array) old('variants', $product->exists ? $product->variants->toArray() : [[]]));
    $main = old('default_variant', $product->exists ? max(0, (int) $product->variants->search(fn ($v) => $v->is_default)) : 0);
@endphp
<x-layouts.admin :title="$product->exists ? $product->getOriginal('name') : 'New product'">
    @if ($product->exists)
        <x-slot:actions>
            @if ($product->status === App\Enums\ProductStatus::Published)<a class="btn btn-outline" target="_blank" href="{{ route('products.show', $product) }}">View in shop</a>@endif
            <x-admin.delete :action="route('admin.products.destroy', $product)" question="Delete this product and its photos? This cannot be undone. Old orders are kept." />
        </x-slot:actions>
    @endif
    {{-- The photos have small forms of their own, so the file field joins the product form by its id. --}}
    <section class="panel mb-6">
        <h2 class="mb-3 font-semibold">Photos</h2>
        <div class="flex flex-wrap gap-3">
            @foreach ($product->images as $image)
                <div class="w-32 space-y-1 text-center">
                    <img src="{{ $image->url() }}" alt="{{ $image->alt }}" class="size-32 rounded-lg object-cover">
                    @if ($loop->first)<x-badge tone="green">Main photo</x-badge>@else<form method="post" action="{{ route('admin.products.images.main', [$product, $image->id]) }}">@csrf<button class="link text-sm">Make main</button></form>@endif
                    <form method="post" action="{{ route('admin.products.images.destroy', [$product, $image->id]) }}" data-confirm="Delete this photo?">@csrf @method('delete')<button class="text-sm text-danger">Delete</button></form>
                </div>
            @endforeach
        </div>
        <div class="mt-3 flex flex-wrap items-end gap-3">
            <label class="text-sm">Add photos (JPG, PNG or WebP, up to 10 MB each)<input type="file" name="images[]" form="product-form" accept="image/jpeg,image/png,image/webp" multiple class="control mt-1"></label>
            <button form="product-form" class="btn btn-primary">Save product</button>
        </div>
    </section>
    <form method="post" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" id="product-form" enctype="multipart/form-data" class="space-y-6">
        @csrf @if ($product->exists) @method('put') @endif
        <section class="panel grid gap-4 sm:grid-cols-2">
            <x-input name="name_bn" label="Name in Bangla" hint="Shown in the shop" :value="$product->name_bn" maxlength="120" />
            <x-input name="name" label="Name in English" hint="Used in the admin, and in the shop when there is no Bangla name" :value="$product->name" required maxlength="120" />
            <x-input name="slug" label="Web address" hint="Small English letters and hyphens, like sundarban-honey" :value="$product->slug" required maxlength="80" />
            <x-select name="category_id" label="Category" :options="$categories->pluck('name', 'id')" :value="$product->category_id" empty="Choose" required />
            <x-input name="search_words" wide="sm:col-span-2" label="Other words customers type" hint="Only for this product. The words of its category work too" :value="$product->search_words" maxlength="500" />
            <x-input name="short" label="Short line" :value="$product->short" maxlength="160" />
            <x-input name="badge" label="Badge on the card" hint="For example: Best seller" :value="$product->badge" maxlength="40" />
            <x-textarea name="summary" wide="sm:col-span-2" label="Description" :value="$product->summary" maxlength="2000" />
            <x-input name="origin" label="Where it comes from" :value="$product->origin" maxlength="120" />
            <x-select name="reach" label="Where you deliver it" hint="Checkout stops an order to a place that is too far" :options="collect(App\Enums\DeliveryZone::cases())->mapWithKeys(fn ($z) => [$z->value => $z->reachText()])" :value="$product->reach" required />
            <x-select name="art" label="Drawing, until you add a photo" :options="config('shop.art')" :value="$product->art" empty="None" />
            <x-select name="status" label="Status" :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])" :value="$product->status" required />
            <x-input name="sort" type="number" label="Order in lists" hint="Smaller numbers come first" :value="$product->sort" required />
            <x-toggle name="is_featured" label="Show first on the home page" :checked="$product->is_featured" />
            <x-toggle name="is_resale" label="Bought from a supplier to sell again" :checked="$product->is_resale" />
            <x-toggle name="is_combo" label="This is a combo: several things sold together" :checked="$product->is_combo" />
        </section>
        <section class="panel" data-rows>
            <h2 class="mb-3 font-semibold">Sizes and prices (whole taka)</h2>
            <div class="space-y-3" data-row-list>@foreach ($sizes as $i => $row)@include('admin.products.partials.size-row')@endforeach</div>
            <template>@include('admin.products.partials.size-row', ['i' => '__i__', 'row' => []])</template>
            <button type="button" class="btn btn-outline btn-small mt-3" data-add-row><i class="fa-solid fa-plus" aria-hidden="true"></i>Add a size</button>
        </section>
        @foreach ([['facts', 'Product details', 'label', 'value', 'Name', 'Detail'], ['sections', 'About the product', 'q', 'a', 'Heading', 'Text'], ['faq', 'Questions and answers', 'q', 'a', 'Question', 'Answer']] as [$list, $heading, $first, $second, $firstLabel, $secondLabel])
            <section class="panel" data-rows>
                <h2 class="mb-3 font-semibold">{{ $heading }}</h2>
                <div class="space-y-2" data-row-list>@foreach (array_values((array) old($list, $product->$list ?? [])) as $i => $row)@include('admin.products.partials.pair-row')@endforeach</div>
                <template>@include('admin.products.partials.pair-row', ['i' => '__i__', 'row' => []])</template>
                <button type="button" class="btn btn-outline btn-small mt-3" data-add-row><i class="fa-solid fa-plus" aria-hidden="true"></i>Add</button>
            </section>
        @endforeach
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">For Google</h2><x-input name="meta_title" label="Title" :value="$product->meta_title" maxlength="70" /><x-input name="meta_description" label="Description" :value="$product->meta_description" maxlength="170" /></section>
        <button class="btn btn-primary">Save product</button>
    </form>
</x-layouts.admin>

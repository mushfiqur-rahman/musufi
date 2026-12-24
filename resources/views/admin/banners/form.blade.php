<x-layouts.admin :title="$banner->exists ? 'Edit banner' : 'New banner'">
    <form method="post" enctype="multipart/form-data" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" class="panel grid max-w-3xl gap-4 sm:grid-cols-2">
        @csrf @if ($banner->exists) @method('put') @endif
        <x-input name="title" wide="sm:col-span-2" label="Title" hint="With a picture, this is read out to people who cannot see it" :value="$banner->title" required maxlength="120" />
        <x-input name="subtitle" wide="sm:col-span-2" label="Second line" :value="$banner->subtitle" maxlength="200" />
        <x-input name="button_text" label="Button text" :value="$banner->button_text" maxlength="40" />
        <x-input name="url" label="Link inside the shop" placeholder="/category/sweets" :value="$banner->url" maxlength="200" />
        <x-select name="placement" label="Place" :options="App\Models\Banner::PLACEMENTS" :value="$banner->placement" required />
        <x-input name="sort" type="number" label="Order" :value="$banner->sort" required />
        <x-input name="image" type="file" wide="sm:col-span-2" label="Picture" hint="JPG, PNG or WebP, up to 10 MB. About 1600 x 640 for the main slider, 800 x 640 for the side, 1800 x 460 for the wide one." accept="image/jpeg,image/png,image/webp" />
        <x-select name="art" label="Drawing, when there is no picture" :options="config('shop.art')" :value="$banner->art" empty="None" />
        <x-toggle name="is_active" label="Show in the shop" :checked="$banner->is_active" />
        <div class="sm:col-span-2"><button class="btn btn-primary">Save banner</button></div>
    </form>
</x-layouts.admin>

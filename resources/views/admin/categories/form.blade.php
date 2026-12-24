<x-layouts.admin :title="$category->exists ? 'Edit category' : 'New category'">
    <form method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="panel grid max-w-3xl gap-4 sm:grid-cols-2">
        @csrf @if ($category->exists) @method('put') @endif
        <x-input name="name" label="Name" :value="$category->name" required maxlength="80" />
        <x-input name="name_bn" label="Name in Bangla" hint="Shown in the shop" :value="$category->name_bn" maxlength="80" />
        <x-input name="slug" label="Web address" hint="Small English letters and hyphens" :value="$category->slug" required maxlength="80" />
        <x-input name="search_words" wide="sm:col-span-2" label="Other words customers type" hint="Works for every product in this category. For example: oil, tel, tail, shorisha" :value="$category->search_words" maxlength="500" />
        <x-input name="blurb" label="Short line" :value="$category->blurb" maxlength="160" />
        <x-textarea name="intro" wide="sm:col-span-2" label="Text at the top of the category" :value="$category->intro" maxlength="2000" />
        <x-input name="policy" wide="sm:col-span-2" label="Delivery and return line" :value="$category->policy" maxlength="200" />
        <x-input name="sort" type="number" label="Order in the menu" :value="$category->sort" required />
        <x-select name="art" label="Drawing" :options="config('shop.art')" :value="$category->art" empty="None" />
        <x-toggle name="is_active" label="Show in the shop" :checked="$category->is_active" />
        <div><button class="btn btn-primary">Save category</button></div>
    </form>
</x-layouts.admin>

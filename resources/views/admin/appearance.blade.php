@php $links = array_values((array) old('links', $settings->get('menu.links'))); @endphp
<x-layouts.admin title="Look and home page">
    <form method="post" enctype="multipart/form-data" action="{{ route('admin.appearance.update') }}" class="max-w-5xl space-y-6">
        @csrf @method('put')
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">Name and logo</h2>
            <x-input name="brand[name]" label="Shop name" :value="$settings->get('brand.name') ?: config('app.name')" required maxlength="60" />
            <x-input name="brand[tagline]" label="Line under the name" :value="$settings->get('brand.tagline')" maxlength="80" />
            <div>
                <x-input name="logo" type="file" label="Logo" hint="PNG or WebP with a clear background works best" accept="image/jpeg,image/png,image/webp" />
                @if ($settings->picture('logo'))<img src="{{ $settings->picture('logo') }}" alt="The logo now" class="mt-3 h-16"><x-toggle name="remove_logo" label="Remove it and use the drawn logo" />@endif
            </div>
            <div>
                <x-input name="share" type="file" label="Picture for Facebook and WhatsApp" hint="Shown with a link to your shop. 1200 x 630 fits best" accept="image/jpeg,image/png,image/webp" />
                <img src="{{ $settings->shareUrl() }}" alt="The picture now" class="mt-3 h-24 rounded">
            </div>
            <x-input name="brand[title]" label="Title for Google" hint="Empty uses the usual one" :value="$settings->get('brand.title')" maxlength="70" />
            <x-input name="brand[description]" label="Description for Google" hint="Empty uses the usual one" :value="$settings->get('brand.description')" maxlength="170" />
            <x-textarea name="brand[footer]" wide="sm:col-span-2" rows="2" label="Text at the bottom of the shop" :value="$settings->get('brand.footer')" maxlength="300" />
        </section>
        <section class="panel" data-rows>
            <h2 class="font-semibold">Menu</h2>
            <p class="mb-3 text-sm text-muted">Links at the top of the shop, beside the products. For example /blog or /page/about.</p>
            @foreach ($errors->get('links.*') as $messages)<p class="mb-2 text-sm text-danger" role="alert">{{ $messages[0] }}</p>@endforeach
            <div class="space-y-2" data-row-list>@foreach ($links as $i => $row)@include('admin.products.partials.pair-row', ['list' => 'links', 'first' => 'text', 'second' => 'url', 'firstLabel' => 'Text', 'secondLabel' => 'Link'])@endforeach</div>
            <template>@include('admin.products.partials.pair-row', ['i' => '__i__', 'row' => [], 'list' => 'links', 'first' => 'text', 'second' => 'url', 'firstLabel' => 'Text', 'secondLabel' => 'Link'])</template>
            <button type="button" class="btn btn-outline btn-small mt-3" data-add-row><i class="fa-solid fa-plus" aria-hidden="true"></i>Add a link</button>
        </section>
        <section class="panel">
            <h2 class="font-semibold">Parts of the home page</h2>
            <p class="mb-3 text-sm text-muted">Smaller numbers come first. The top of the page comes from <a class="link" href="{{ route('admin.banners.index') }}">Banners</a>.</p>
            <div class="divide-y divide-line">
                @foreach ($parts as $key => $name)
                    <div class="grid items-center gap-x-4 gap-y-1 py-2 sm:grid-cols-[1.4fr_5rem_2fr]">
                        <x-toggle :name="'home['.$key.'][show]'" :label="$name" :checked="$settings->get('home.'.$key.'.show')" />
                        <input type="number" min="0" max="99" name="home[{{ $key }}][sort]" value="{{ old('home.'.$key.'.sort', $settings->get('home.'.$key.'.sort')) }}" class="control" aria-label="Place of {{ $name }}" required>
                        @if (in_array($key, ['shelves', 'story', 'wide'], true))
                            <span class="text-sm text-muted">{{ ['shelves' => 'Headings are the category names', 'story' => 'Heading and text are below', 'wide' => 'Comes from Banners'][$key] }}</span>
                        @else
                            <input name="home[{{ $key }}][title]" value="{{ old('home.'.$key.'.title', $settings->get('home.'.$key.'.title')) }}" class="control" aria-label="Heading of {{ $name }}" placeholder="Heading. Empty uses the usual one" maxlength="120">
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">About the shop, on the home page</h2>
            <x-input name="story[title]" wide="sm:col-span-2" label="Heading" :value="$settings->get('story.title')" maxlength="120" />
            <x-textarea name="story[text]" wide="sm:col-span-2" rows="4" label="Text" :value="$settings->get('story.text')" maxlength="1000" />
            <x-input name="story[button]" label="Button text" :value="$settings->get('story.button')" maxlength="40" />
            <x-input name="story[url]" label="Link" :value="$settings->get('story.url')" maxlength="200" />
        </section>
        <button class="btn btn-primary">Save</button>
    </form>
</x-layouts.admin>

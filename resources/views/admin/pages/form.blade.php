<x-layouts.admin :title="$page->exists ? 'Edit page' : 'New page'">
    <form method="post" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" class="panel max-w-4xl space-y-4">
        @csrf @if ($page->exists) @method('put') @endif
        <x-input name="title" label="Title" :value="$page->title" required maxlength="120" />
        <x-input name="slug" label="Web address" hint="Small English letters and hyphens" :value="$page->slug" required maxlength="80" />
        <x-textarea name="body" rows="18" label="Text" hint="## makes a heading, - makes a list, **bold**, [text](link)" :value="$page->body" required />
        <x-input name="meta_description" label="Description for Google" :value="$page->meta_description" maxlength="170" />
        <x-input name="sort" type="number" label="Order in the footer" :value="$page->sort" required />
        <x-toggle name="is_published" label="Published" :checked="$page->is_published" />
        <x-toggle name="in_footer" label="Link in the footer" :checked="$page->in_footer" />
        <button class="btn btn-primary">Save page</button>
    </form>
</x-layouts.admin>

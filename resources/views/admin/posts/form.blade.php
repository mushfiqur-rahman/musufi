<x-layouts.admin :title="$post->exists ? 'Edit post' : 'New post'">
    <form method="post" enctype="multipart/form-data" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="panel grid max-w-5xl gap-4 sm:grid-cols-2">
        @csrf @if ($post->exists) @method('put') @endif
        <x-input name="title" wide="sm:col-span-2" label="Title" hint="A question customers ask works well" :value="$post->title" required maxlength="150" />
        <x-textarea name="answer" wide="sm:col-span-2" label="Short answer" hint="Two or three sentences at the top. Google and AI assistants often quote this part." :value="$post->answer" maxlength="500" />
        <x-textarea name="body" wide="sm:col-span-2" rows="18" label="Text" hint="## makes a heading, - makes a list, **bold**, [text](link)" :value="$post->body" required />
        <x-input name="slug" label="Web address" hint="Small English letters and hyphens" :value="$post->slug" required maxlength="80" />
        <x-input name="author" label="Writer" hint="Empty shows the shop's name" :value="$post->author" maxlength="80" />
        <x-select name="category_id" label="Show products from" :options="$categories" :value="$post->category_id" empty="No products" />
        <x-input name="published_at" type="datetime-local" label="Date" hint="A date in the future keeps the post hidden until then" :value="$post->published_at?->format('Y-m-d\TH:i')" required />
        <x-input name="image" type="file" label="Picture" hint="JPG, PNG or WebP, up to 10 MB" accept="image/jpeg,image/png,image/webp" />
        <x-select name="art" label="Drawing, when there is no picture" :options="config('shop.art')" :value="$post->art" empty="None" />
        <x-input name="meta_title" label="Title for Google" :value="$post->meta_title" maxlength="70" />
        <x-input name="meta_description" label="Description for Google" :value="$post->meta_description" maxlength="170" />
        <x-toggle name="is_published" label="Published" :checked="$post->is_published" />
        <div class="sm:col-span-2"><button class="btn btn-primary">Save post</button></div>
    </form>
</x-layouts.admin>

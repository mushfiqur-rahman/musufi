<x-layouts.store type="article" :title="$post->meta_title ?: $post->title" :description="$post->summary()" :image="$post->imageUrl() ? url($post->imageUrl()) : null">
    <x-slot:head><x-json-ld :data="$schema" /></x-slot:head>
    <div class="wrap pt-4">
        <x-breadcrumbs :items="[__('Blog') => route('blog'), $post->title => route('blog.show', $post)]" />
        <div class="grid gap-12 lg:grid-cols-[minmax(0,1fr)_20rem] xl:gap-20 2xl:grid-cols-[minmax(0,1fr)_26rem]">
            <article>
                <h1 class="max-w-[24ch] text-3xl leading-snug sm:text-4xl sm:leading-snug">{{ $post->title }}</h1>
                <p class="mt-3 text-sm text-muted">{{ $post->author ?: config('app.name') }}, <time datetime="{{ $post->published_at->toDateString() }}">{{ num($post->published_at->translatedFormat('j F Y')) }}</time></p>
                @if ($post->answer)<p class="mt-6 max-w-[70ch] rounded-2xl bg-green-100 p-5 text-lg leading-loose sm:p-6">{{ $post->answer }}</p>@endif
                @if ($post->imageUrl())<img src="{{ $post->imageUrl() }}" alt="" class="mt-6 w-full max-w-4xl rounded-2xl">@endif
                <div class="prose-shop mt-4 max-w-[70ch] text-lg">{{ $post->html() }}</div>
            </article>
            <aside class="space-y-10">
                @if ($products->isNotEmpty())
                    <section><h2 class="mb-4 text-xl">{{ __('Food from this post') }}</h2>
                        <ul class="space-y-4">@foreach ($products as $p)<li><a class="group flex items-center gap-4" href="{{ route('products.show', $p) }}"><x-product-picture :product="$p" class="size-20 shrink-0 rounded-xl" /><span><span class="block font-semibold group-hover:underline">{{ $p->localName() }}</span><span class="font-bold text-gur-700">{{ taka($p->mainVariant()->price) }}</span> <span class="text-sm text-muted">{{ $p->mainVariant()->localLabel() }}</span></span></a></li>@endforeach</ul>
                    </section>
                @endif
                @if ($more->isNotEmpty())<section><h2 class="mb-4 text-xl">{{ __('More posts') }}</h2><ul class="space-y-3">@foreach ($more as $p)<li><a class="link underline" href="{{ route('blog.show', $p) }}">{{ $p->title }}</a></li>@endforeach</ul></section>@endif
            </aside>
        </div>
    </div>
</x-layouts.store>

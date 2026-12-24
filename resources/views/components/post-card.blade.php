@props(['post', 'tag' => 'h3'])
<article class="group">
    <a href="{{ route('blog.show', $post) }}" class="block overflow-hidden rounded-2xl bg-green-100" tabindex="-1" aria-hidden="true">
        @if ($post->imageUrl())<img src="{{ $post->imageUrl() }}" alt="" loading="lazy" class="aspect-[16/9] w-full object-cover">@else<x-art :name="$post->art ?? 'jar'" class="mx-auto aspect-[16/9] h-full w-full p-4" />@endif
    </a>
    <{{ $tag }} class="mt-3 text-xl leading-snug"><a class="hover:text-green-800 hover:underline" href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></{{ $tag }}>
    <p class="mt-1 line-clamp-2 leading-relaxed text-muted">{{ $post->summary() }}</p>
</article>

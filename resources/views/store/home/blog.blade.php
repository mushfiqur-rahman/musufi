@if ($posts->isNotEmpty())
    <section class="wrap mt-16" aria-labelledby="blog">
        <x-section-heading id="blog" :title="$heading" :href="route('blog')" :more="__('Read all posts')" />
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($posts as $post)<x-post-card :$post />@endforeach</div>
    </section>
@endif

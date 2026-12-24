<x-layouts.store :title="__('Blog')" :description="__('How to choose, keep and cook the food we sell: molasses, sweets, honey and more.')">
    <div class="wrap pt-4">
        <x-breadcrumbs :items="[__('Blog') => route('blog')]" />
        <h1 class="text-3xl sm:text-4xl">{{ __('Blog') }}</h1>
        <p class="mt-2 mb-8 text-lg text-muted">{{ __('How to choose, keep and cook the food we sell: molasses, sweets, honey and more.') }}</p>
        @if ($posts->isEmpty())<p>{{ __('There are no posts yet.') }} <a class="link underline" href="{{ route('products.index') }}">{{ __('See all products') }}</a></p>@endif
        <div class="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">@foreach ($posts as $post)<x-post-card :$post tag="h2" />@endforeach</div>
        <div class="mt-12">{{ $posts->links() }}</div>
    </div>
</x-layouts.store>

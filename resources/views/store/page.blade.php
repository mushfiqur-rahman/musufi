<x-layouts.store :title="$page->title" :description="$page->meta_description ?: Str::limit(strip_tags($page->html()), 160)">
    <article class="wrap pt-4"><x-breadcrumbs :items="[$page->title => route('page', $page)]" /><div><h1 class="mb-6 text-3xl sm:text-4xl">{{ $page->title }}</h1><div class="prose-shop">{{ $page->html() }}
        @if ($services)<h2>{{ __('Companies we work with') }}</h2><ul>@foreach ($services as $service)<li>{{ $service->privacyNote() }}</li>@endforeach</ul>@endif
    </div></div></article>
</x-layouts.store>

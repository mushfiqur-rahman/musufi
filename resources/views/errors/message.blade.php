{{-- Uses no database, so it still works when the database is the problem. --}}
<x-layouts.base :title="$heading" script="resources/js/store.js" noindex>
    <body class="grid min-h-screen place-items-center p-6 text-center">
        <main>
            <x-logo />
            <h1 class="mt-8 text-3xl">{{ $heading }}</h1>
            <p class="mt-2 text-muted">{{ $text }}</p>
            <a class="btn btn-primary mt-6" href="{{ url('/') }}">{{ __('Go to the home page') }}</a>
        </main>
    </body>
</x-layouts.base>

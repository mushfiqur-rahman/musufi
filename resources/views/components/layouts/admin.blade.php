@props(['title'])
<x-layouts.base :$title script="resources/js/admin.js" noindex>
    <body class="lg:grid lg:min-h-screen lg:grid-cols-[15rem_1fr]">
        <aside class="hidden bg-green-950 lg:block"><div class="sticky top-0 h-screen overflow-y-auto p-4 [scrollbar-color:#ffffff40_transparent] [scrollbar-width:thin]">@include('admin.partials.menu', ['name' => 'menu-side'])</div></aside>
        <dialog id="admin-menu" class="m-0 h-dvh max-h-none w-64 bg-green-950 p-4 backdrop:bg-black/50" aria-label="Menu">@include('admin.partials.menu', ['name' => 'menu-small'])</dialog>
        <div class="min-w-0">
            <header class="flex min-h-16 items-center gap-3 border-b border-line bg-white px-4 lg:px-8">
                <button type="button" class="size-11 text-xl lg:hidden" data-open="admin-menu" aria-label="Menu"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                <a class="link text-sm" href="{{ route('home') }}" target="_blank"><i class="fa-solid fa-store" aria-hidden="true"></i> View shop</a>
                <p class="ml-auto text-right text-sm leading-tight"><b class="block font-medium">{{ auth()->user()->name }}</b><a href="{{ route('account.security') }}" class="text-muted hover:underline">{{ auth()->user()->staffRole?->name }}, security</a></p>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-outline btn-small">Sign out</button></form>
            </header>
            <main class="p-4 lg:p-8">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3"><h1 class="text-2xl">{{ $title }}</h1><div class="flex flex-wrap gap-2">{{ $actions ?? '' }}</div></div>
                <x-flash />
                @if ($errors->any())
                    <div role="alert" class="mb-4 rounded-lg border border-danger bg-red-50 px-4 py-3 text-sm text-danger"><p class="font-medium">Not saved. Please check:</p><ul class="list-disc pl-5">@foreach (array_unique($errors->all()) as $message)<li>{{ $message }}</li>@endforeach</ul></div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </body>
</x-layouts.base>

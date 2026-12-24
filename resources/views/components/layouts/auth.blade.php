@props(['title', 'text' => null, 'icon' => 'fa-solid fa-user-lock', 'wide' => false])
<x-layouts.store :$title noindex>
    <div class="wrap pt-8">
        <div class="mx-auto rounded-2xl bg-white p-5 shadow-md sm:p-10 {{ $wide ? 'max-w-6xl' : 'max-w-lg' }}">
            <x-auth-heading :$title :$text :$icon class="mb-8 {{ $wide ? 'justify-center' : '' }}" />
            @if (session('status'))<p role="status" class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ __(session('status')) }}</p>@endif
            {{ $slot }}
            @isset($below)<p class="mt-6 text-center">{{ $below }}</p>@endisset
        </div>
    </div>
</x-layouts.store>

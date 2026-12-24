@props(['name', 'label', 'hint' => null, 'required' => false])
@php
    // "contact[phone]" is "contact.phone" in the error bag.
    $key = str_replace(['[', ']'], ['.', ''], $name);
@endphp
<div {{ $attributes->class('space-y-1') }}>
    <label for="{{ $key }}" class="block text-sm font-medium">{{ $label }}@if ($required)<span class="text-danger" aria-hidden="true"> *</span>@endif</label>
    {{ $slot }}
    @if ($hint)<p class="text-xs text-muted">{{ $hint }}</p>@endif
    @error($key)<p class="text-sm text-danger" id="{{ $key }}-error">{{ $message }}</p>@enderror
</div>

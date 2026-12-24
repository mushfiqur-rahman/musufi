@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'required' => false, 'wide' => ''])
@php $key = str_replace(['[', ']'], ['.', ''], $name); @endphp
<x-field :$name :$label :$hint :$required :class="$wide">
    <input id="{{ $key }}" name="{{ $name }}" type="{{ $type }}" @if (! in_array($type, ['password', 'file'], true)) value="{{ old($key, $value) }}" @endif
        @required($required) @error($key) aria-invalid="true" aria-describedby="{{ $key }}-error" @enderror {{ $attributes->class('control') }}>
</x-field>

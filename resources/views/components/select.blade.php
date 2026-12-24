{{-- options: value => text --}}
@props(['name', 'label', 'options', 'value' => null, 'empty' => null, 'hint' => null, 'required' => false, 'wide' => ''])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $chosen = old($key, $value instanceof BackedEnum ? $value->value : $value);
@endphp
<x-field :$name :$label :$hint :$required :class="$wide">
    <select id="{{ $key }}" name="{{ $name }}" @required($required) @error($key) aria-invalid="true" @enderror {{ $attributes->class('control') }}>
        @if ($empty !== null)<option value="">{{ $empty }}</option>@endif
        @foreach ($options as $id => $text)
            <option value="{{ $id }}" @selected((string) $chosen === (string) $id)>{{ $text }}</option>
        @endforeach
    </select>
</x-field>

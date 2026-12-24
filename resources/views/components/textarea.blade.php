@props(['name', 'label', 'value' => null, 'hint' => null, 'required' => false, 'rows' => 3, 'wide' => ''])
@php $key = str_replace(['[', ']'], ['.', ''], $name); @endphp
<x-field :$name :$label :$hint :$required :class="$wide">
    <textarea id="{{ $key }}" name="{{ $name }}" rows="{{ $rows }}" @required($required) @error($key) aria-invalid="true" @enderror {{ $attributes->class('control') }}>{{ old($key, $value) }}</textarea>
</x-field>

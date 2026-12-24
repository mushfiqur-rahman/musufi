@props(['name', 'label', 'checked' => false])
@php $key = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div>
    <label class="flex min-h-11 items-center gap-3">
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" name="{{ $name }}" value="1" class="size-5 accent-green-700" @checked(old($key, $checked)) {{ $attributes }}>
        <span>{{ $label }}</span>
    </label>
    @error($key)<p class="text-sm text-danger">{{ $message }}</p>@enderror
</div>

{{-- A box with an icon in front. The label is read aloud but not shown, so the placeholder has to say the same. --}}
@props(['name', 'label', 'icon', 'type' => 'text'])
<div>
    <label for="{{ $name }}" class="sr-only">{{ $label }}</label>
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 grid w-13 place-items-center text-xl text-green-700"><i class="{{ $icon }}" aria-hidden="true"></i></span>
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ old($name) }}" @endif required
            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror {{ $attributes->class(['control h-13 pl-13 shadow-sm', 'pr-13' => $type === 'password'])->merge(['placeholder' => $label]) }}>
        @if ($type === 'password')
            <button type="button" data-show-password="{{ $name }}" class="absolute inset-y-0 right-0 grid w-13 place-items-center text-muted hover:text-green-800" aria-pressed="false" aria-label="{{ __('Show password') }}"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
        @endif
    </div>
    @error($name)<p class="mt-1 text-sm text-danger" id="{{ $name }}-error">{{ $message }}</p>@enderror
</div>

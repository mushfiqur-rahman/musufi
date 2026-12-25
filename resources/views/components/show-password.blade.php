{{-- The eye at the end of a password box. The box needs a parent with class "relative". See lib/passwords.js. --}}
@props(['for'])
<button type="button" data-show-password="{{ $for }}" {{ $attributes->class('absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-lg text-muted hover:text-green-800 focus-visible:-outline-offset-2') }} aria-pressed="false" aria-label="{{ __('Show password') }}"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>

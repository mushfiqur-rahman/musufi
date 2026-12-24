<x-layouts.auth :title="__('Enter your code')" :text="__('We sent it to :phone', ['phone' => num($phone)])" icon="fa-solid fa-comment-sms">
    <form method="post" action="{{ route('login.code.check') }}" class="space-y-4">
        @csrf
        <x-input name="code" :label="__('6-digit code')" required inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus class="h-14 text-center text-2xl tracking-[0.5em]" />
        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="remember" value="1" class="size-5 accent-green-700"> {{ __('Remember me') }}</label>
        <button class="btn btn-primary h-12 w-full">{{ __('Sign in') }}</button>
    </form>
    <form method="post" action="{{ route('login.code.send') }}" class="mt-6 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-sm">
        @csrf
        <input type="hidden" name="phone" value="{{ $phone }}">
        <button class="link min-h-11">{{ __('Send a new code') }}</button>
        <a class="link" href="{{ route('login') }}">{{ __('Use another number') }}</a>
        @error('phone')<p class="w-full text-center text-danger">{{ $message }}</p>@enderror
    </form>
</x-layouts.auth>

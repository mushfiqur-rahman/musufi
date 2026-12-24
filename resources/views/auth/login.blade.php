@php
    $byCode = app(App\Services\Sms::class)->isReady();
    // On a development computer the button also shows before the keys are there, and says so when pressed.
    $byGoogle = App\Http\Controllers\Auth\GoogleSignInController::isReady() || app()->isLocal();
@endphp
<x-layouts.auth :title="__('Sign in')" :text="__('Access your account securely')" :wide="$byCode">
    <div @class(['grid gap-6 lg:grid-cols-[1fr_7.5rem_1fr] lg:gap-0' => $byCode])>
        @if ($byCode)
            <section class="rounded-2xl bg-paper p-5 sm:p-8" aria-labelledby="by-code">
                <h2 id="by-code" class="mb-4 text-lg">{{ __('Sign in with mobile number') }}</h2>
                <form method="post" action="{{ route('login.code.send') }}" class="space-y-4">
                    @csrf
                    <x-icon-input name="phone" type="tel" icon="fa-solid fa-mobile-screen-button" :label="__('Mobile number')" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="tel-national" maxlength="20" />
                    <button class="btn btn-primary h-12 w-full">{{ __('Send code') }}</button>
                </form>
                <p class="mt-4 text-sm text-muted">{{ __('We send a 6-digit code by SMS. New here? This also makes your account.') }}</p>
            </section>
            <div class="flex items-center justify-center gap-4 lg:flex-col lg:gap-0">
                <span class="h-px grow bg-line lg:h-auto lg:w-px" aria-hidden="true"></span>
                <span class="grid size-14 place-items-center rounded-full border-2 border-line font-medium text-muted">{{ __('OR') }}</span>
                <span class="h-px grow bg-line lg:h-auto lg:w-px" aria-hidden="true"></span>
            </div>
        @endif
        <section class="rounded-2xl bg-paper p-5 sm:p-8" aria-labelledby="by-password">
            <h2 id="by-password" class="mb-4 text-lg">{{ __('Sign in with password') }}</h2>
            <form method="post" action="{{ route('login.store') }}" class="space-y-4">
                @csrf
                <x-icon-input name="email" icon="fa-regular fa-user" :label="__('Email or phone number')" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="255" />
                <x-icon-input name="password" type="password" icon="fa-solid fa-lock" :label="__('Password')" autocomplete="current-password" />
                <div class="flex flex-wrap items-center justify-between gap-x-4">
                    <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="remember" value="1" class="size-5 accent-green-700"> {{ __('Remember me') }}</label>
                    <a class="text-green-800 underline underline-offset-4" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                </div>
                <button class="btn btn-primary h-12 w-full">{{ __('Sign in') }}</button>
            </form>
        </section>
    </div>
    @if ($byGoogle)
        <p class="mx-auto mt-10 flex max-w-lg items-center gap-4 before:h-px before:grow before:bg-line after:h-px after:grow after:bg-line">{{ __('or sign in with') }}</p>
        <a class="mx-auto mt-4 grid size-14 place-items-center rounded-full border border-line bg-white shadow-sm hover:bg-green-50" href="{{ route('login.google') }}" aria-label="{{ __('Sign in with Google') }}"><img src="{{ asset('google.svg') }}" width="26" height="26" alt=""></a>
    @endif
    <x-slot:below>{{ __('Don\'t have an account?') }} <a class="text-green-800 underline underline-offset-4" href="{{ route('register') }}">{{ __('Create an account') }}</a></x-slot:below>
</x-layouts.auth>

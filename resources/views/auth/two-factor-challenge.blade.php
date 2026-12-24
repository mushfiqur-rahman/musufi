<x-layouts.auth :title="__('Two-step login')">
    <form method="post" action="{{ route('two-factor.login.store') }}" class="space-y-4">
        @csrf
        <x-input name="code" :label="__('Code from your authenticator app')" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus />
        <button class="btn btn-primary w-full">{{ __('Sign in') }}</button>
    </form>
    <details class="mt-6 border-t border-line pt-4">
        <summary class="link">{{ __('Lost your phone? Use a recovery code') }}</summary>
        <form method="post" action="{{ route('two-factor.login.store') }}" class="mt-4 space-y-4">
            @csrf
            <x-input name="recovery_code" :label="__('Recovery code')" autocomplete="off" />
            <button class="btn btn-outline w-full">{{ __('Sign in') }}</button>
        </form>
    </details>
</x-layouts.auth>

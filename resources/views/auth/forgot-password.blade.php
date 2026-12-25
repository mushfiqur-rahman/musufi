<x-layouts.auth :title="__('Forgot your password?')" icon="fa-solid fa-key">
    <form method="post" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <p class="text-muted">{{ __('We will email you a link to choose a new password. It works for :minutes minutes.', ['minutes' => num(config('auth.passwords.users.expire'))]) }}</p>
        <x-input name="email" type="email" :label="__('Email address')" required autocomplete="username" autofocus />
        <button class="btn btn-primary w-full">{{ __('Email me the link') }}</button>
    </form>
</x-layouts.auth>

<x-layouts.auth :title="__('Enter your password')">
    <form method="post" action="{{ route('password.confirm.store') }}" class="space-y-4">
        @csrf
        <p class="text-muted">{{ __('This part of the site is protected. Enter your password to go on.') }}</p>
        <x-input name="password" type="password" :label="__('Password')" required autocomplete="current-password" autofocus />
        <button class="btn btn-primary w-full">{{ __('Continue') }}</button>
    </form>
</x-layouts.auth>

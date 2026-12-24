<x-layouts.auth :title="__('Choose a new password')">
    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-input name="email" type="email" :label="__('Email address')" :value="is_string($request->query('email')) ? $request->query('email') : ''" required autocomplete="username" />
        <x-input name="password" type="password" :label="__('New password')" :hint="__('At least 10 characters, with letters and numbers')" required autocomplete="new-password" />
        <x-input name="password_confirmation" type="password" :label="__('Password again')" required autocomplete="new-password" />
        <button class="btn btn-primary w-full">{{ __('Save password') }}</button>
    </form>
</x-layouts.auth>

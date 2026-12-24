<x-layouts.auth :title="__('Create an account')" :text="__('Follow your orders and save your addresses')" icon="fa-solid fa-user-plus">
    <form method="post" action="{{ route('register.store') }}" class="space-y-4">
        @csrf
        <x-input name="name" :label="__('Full name')" required maxlength="80" autocomplete="name" autofocus />
        <x-input name="email" type="email" :label="__('Email address')" required autocomplete="username" />
        <x-input name="phone" type="tel" :label="__('Mobile number')" required autocomplete="tel" placeholder="01XXXXXXXXX" />
        <x-input name="password" type="password" :label="__('Password')" :hint="__('At least 10 characters, with letters and numbers')" required autocomplete="new-password" />
        <x-input name="password_confirmation" type="password" :label="__('Password again')" required autocomplete="new-password" />
        <button class="btn btn-primary w-full">{{ __('Create an account') }}</button>
    </form>
    <x-slot:below>{{ __('Already have an account?') }} <a class="link" href="{{ route('login') }}">{{ __('Sign in') }}</a></x-slot:below>
</x-layouts.auth>

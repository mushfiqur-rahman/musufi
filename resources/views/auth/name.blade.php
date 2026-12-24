<x-layouts.auth :title="__('What is your name?')" :text="__('Your number :phone is confirmed.', ['phone' => num($phone)])" icon="fa-solid fa-user-check">
    <form method="post" action="{{ route('login.name.store') }}" class="space-y-4">
        @csrf
        <x-input name="name" :label="__('Full name')" required maxlength="80" autocomplete="name" autofocus />
        <button class="btn btn-primary h-12 w-full">{{ __('Create my account') }}</button>
    </form>
    <x-slot:below>{{ __('Already have an account with this number?') }} <a class="link" href="{{ route('login') }}">{{ __('Sign in with your password once') }}</a> {{ __('and codes will work from then on.') }}</x-slot:below>
</x-layouts.auth>

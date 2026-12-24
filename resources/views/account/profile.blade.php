@php $errors->put('default', $errors->getBag('default')->merge($errors->getBag('updateProfileInformation'))); @endphp
<x-layouts.account :title="__('Profile')">
    @if (session('status') === 'profile-information-updated')<p role="status" class="mb-4 rounded-lg bg-green-50 p-3 text-green-800">{{ __('Profile saved') }}</p>@endif
    <form method="post" action="{{ route('user-profile-information.update') }}" class="panel max-w-xl space-y-4">
        @csrf @method('put')
        <x-input name="name" :label="__('Full name')" :value="$user->name" required maxlength="80" autocomplete="name" />
        <x-input name="phone" type="tel" :label="__('Mobile number')" :value="$user->phone" required autocomplete="tel" />
        <x-input name="email" type="email" :label="__('Email address')" :value="$user->email" :required="$user->email !== null" autocomplete="email" />
        @if ($user->email !== null && $user->hasPassword())<x-input name="current_password" type="password" :label="__('Current password')" :hint="__('Only needed when you change your email address')" autocomplete="current-password" />@elseif ($user->email !== null)<p class="text-sm text-muted">{{ __('To change your email address, first choose a password under "Password and security".') }}</p>@endif
        <button class="btn btn-primary">{{ __('Save profile') }}</button>
    </form>
</x-layouts.account>

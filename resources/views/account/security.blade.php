@php
    foreach (['updatePassword', 'confirmTwoFactorAuthentication'] as $bag) {
        $errors->put('default', $errors->getBag('default')->merge($errors->getBag($bag)));
    }
    $status = session('status');
@endphp
<x-layouts.account :title="__('Password and security')">
    <div class="grid items-start gap-6 xl:grid-cols-2">
        <section class="panel">
            <h2 class="mb-4 text-lg">{{ $user->hasPassword() ? __('Change password') : __('Choose a password') }}</h2>
            @if ($status === 'password-updated')<p role="status" class="mb-4 rounded-lg bg-green-50 p-3 text-green-800">{{ __('Password changed. Other devices are signed out.') }}</p>@endif
            <form method="post" action="{{ route('user-password.update') }}" class="space-y-4">
                @csrf @method('put')
                @if ($user->hasPassword())<x-input name="current_password" type="password" :label="__('Current password')" required autocomplete="current-password" />@else<p class="text-muted">{{ __('You sign in without a password. You can add one as a second way in.') }}</p>@endif
                <x-input name="password" type="password" :label="__('New password')" :hint="__('At least 10 characters, with letters and numbers')" required autocomplete="new-password" />
                <x-input name="password_confirmation" type="password" :label="__('Password again')" required autocomplete="new-password" />
                <button class="btn btn-primary">{{ $user->hasPassword() ? __('Change password') : __('Save password') }}</button>
            </form>
        </section>
        <section class="panel">
            <h2 class="mb-2 text-lg">{{ __('Two-step login') }}</h2>
            <p class="mb-4 text-muted">{{ __('After your password, you also enter a code from an app on your phone, such as Google Authenticator.') }}</p>
            @if (! $user->hasPassword())
                <p>{{ __('Choose a password first.') }}</p>
            @elseif (! $user->two_factor_secret)
                <form method="post" action="{{ route('two-factor.enable') }}">@csrf<button class="btn btn-primary">{{ __('Turn on') }}</button></form>
            @elseif (! $passwordConfirmed)
                {{-- The key and recovery codes only show after the password was entered recently. --}}
                <p class="mb-3">@if ($user->two_factor_confirmed_at)<x-badge tone="green" icon="fa-check">{{ __('On') }}</x-badge>@endif</p>
                <a class="btn btn-outline" href="{{ route('password.confirm') }}">{{ __('Enter your password to manage it') }}</a>
            @elseif (! $user->two_factor_confirmed_at)
                <ol class="list-decimal space-y-4 pl-5">
                    <li>{{ __('Scan this with your authenticator app:') }}<div class="mt-2 w-fit rounded-lg border border-line bg-white p-2">{!! $user->twoFactorQrCodeSvg() !!}</div><p class="mt-2 text-sm break-all text-muted">{{ __('Or type this key:') }} {{ Laravel\Fortify\Fortify::currentEncrypter()->decrypt($user->two_factor_secret) }}</p></li>
                    <li>{{ __('Enter the 6-digit code it shows:') }}
                        <form method="post" action="{{ route('two-factor.confirm') }}" class="mt-2 space-y-3">@csrf<x-input name="code" :label="__('Code')" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required /><button class="btn btn-primary">{{ __('Finish') }}</button></form>
                    </li>
                </ol>
            @else
                <p class="mb-3"><x-badge tone="green" icon="fa-check">{{ __('On') }}</x-badge></p>
                <details class="mb-4" @if ($status === 'two-factor-authentication-confirmed' || $status === 'recovery-codes-generated') open @endif>
                    <summary class="link">{{ __('Show recovery codes') }}</summary>
                    <p class="my-2 text-sm">{{ __('Write these down. Each one signs you in once if you lose your phone.') }}</p>
                    <ul class="grid gap-1 rounded-lg bg-green-50 p-3 text-sm">@foreach ($user->recoveryCodes() as $code)<li>{{ $code }}</li>@endforeach</ul>
                    <form method="post" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="mt-3">@csrf<button class="btn btn-outline btn-small">{{ __('Make new codes') }}</button></form>
                </details>
                <form method="post" action="{{ route('two-factor.disable') }}" data-confirm="{{ __('Turn off two-step login?') }}">@csrf @method('delete')<button class="btn btn-danger">{{ __('Turn off') }}</button></form>
            @endif
        </section>
    </div>
</x-layouts.account>

@php
    $layout = str_starts_with($screen, 'office_') ? 'layouts.office-auth' : 'layouts.portal';
    $title = match ($screen) {
        'office_challenge' => 'office_verify',
        'reset', 'reset_code' => 'reset_title',
        default => $screen,
    };
    $action = match ($screen) {
        'login' => 'login.store',
        'register' => 'register.store',
        'forgot' => 'password.code.send',
        'reset' => 'password.update',
        'reset_code' => 'password.code.verify',
        'office_login' => 'office.login.store',
        'office_challenge' => 'office.challenge.verify',
        default => null,
    };
    $submit = match ($screen) {
        'login', 'office_login' => 'login',
        'register' => 'register',
        'forgot' => 'otp_send',
        'reset', 'reset_code' => 'reset_title',
        default => 'verify',
    };
@endphp
@extends($layout, ['titleBn' => __('accounts.'.$title, [], 'bn'), 'titleEn' => __('accounts.'.$title, [], 'en')])

@section('content')
    <section class="panel portal-stack auth-panel">
        <h1 class="panel-heading" data-i18n="accounts.{{ $title }}">{{ __('accounts.'.$title) }}</h1>
        @include('accounts.messages')
        @if ($screen === 'office_recovery')
            <p data-i18n="accounts.store_codes">{{ __('accounts.store_codes') }}</p>
            <ul class="recovery-codes">
                @foreach ($codes as $code)
                    <li><code>{{ $code }}</code></li>
                @endforeach
            </ul>
            <a class="portal-action" href="{{ route('office.dashboard') }}" data-i18n="accounts.continue">{{ __('accounts.continue') }}</a>
        @else
            <form method="post" class="form-grid auth-form" action="{{ route($action) }}">
                @csrf
                @if (in_array($screen, ['login', 'office_login', 'forgot'], true))
                    <x-account-field name="login" :label="$screen === 'forgot' ? 'recovery_id' : 'login_id'" :value="old('login')" autocomplete="username" maxlength="254" />
                @endif
                @if ($screen === 'register')
                    <x-account-field name="name" label="name" :value="old('name')" autocomplete="name" maxlength="160" />
                    <x-account-field name="username" label="username" :value="old('username')" autocomplete="username" maxlength="39" />
                    <x-account-field name="email" label="email" type="email" :value="old('email')" autocomplete="email" maxlength="254" />
                    <x-account-field name="mobile" label="mobile" type="tel" :value="old('mobile')" autocomplete="tel" maxlength="32" />
                    @if ($branches->isNotEmpty())
                        <label>
                            <span data-i18n="accounts.branch">{{ __('accounts.branch') }}</span>
                            <select name="branch_id" required>
                                <option value="" data-i18n="accounts.branch">{{ __('accounts.branch') }}</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" data-copy-bn="{{ $branch->name_bn }}" data-copy-en="{{ $branch->name_en }}" @selected((string) $branch->id === old('branch_id'))>{{ app()->isLocale('en') ? $branch->name_en : $branch->name_bn }}</option>
                                @endforeach
                            </select>
                        </label>
                    @else
                        <p class="form-message" data-i18n="catalogue.no_registration_branches">{{ __('catalogue.no_registration_branches') }}</p>
                    @endif
                @endif
                @if ($screen === 'reset')
                    <input type="hidden" name="token" value="{{ $token }}">
                    <x-account-field name="email" label="email" type="email" :value="old('email', $email)" autocomplete="email" maxlength="254" />
                @endif
                @if ($screen === 'reset_code')
                    <p data-i18n="accounts.otp_help">{{ __('accounts.otp_help') }}</p>
                    <x-account-field name="code" label="otp_code" autocomplete="one-time-code" inputmode="numeric" maxlength="6" dir="ltr" />
                @endif
                @if (in_array($screen, ['register', 'reset', 'reset_code'], true))
                    <x-account-field name="password" label="password_new" type="password" autocomplete="new-password" :minlength="App\Support\AccountAccess::StudentPasswordMinimum" maxlength="72" />
                    <x-account-field name="password_confirmation" label="password_confirmation" type="password" autocomplete="new-password" :minlength="App\Support\AccountAccess::StudentPasswordMinimum" maxlength="72" />
                    @php($passwordHint = $screen === 'register' ? 'password_hint' : 'password_reset_hint')
                    <small data-i18n="accounts.{{ $passwordHint }}">{{ __('accounts.'.$passwordHint) }}</small>
                @elseif (in_array($screen, ['login', 'office_login'], true))
                    <x-account-field name="password" label="password" type="password" autocomplete="current-password" maxlength="160" />
                @endif
                @if (in_array($screen, ['register', 'reset', 'reset_code', 'login'], true))
                    <button type="button" class="portal-action password-visibility" data-password-toggle aria-pressed="false" data-i18n="accounts.password_show" hidden>{{ __('accounts.password_show') }}</button>
                @endif
                @if ($screen === 'login')
                    <label class="field-checkbox">
                        <input name="remember" type="checkbox" value="1" @checked(old('remember'))>
                        <span data-i18n="accounts.remember">{{ __('accounts.remember') }}</span>
                    </label>
                @endif
                @if ($screen === 'office_challenge')
                    @if ($setupKey)
                        <p data-i18n="accounts.setup_help">{{ __('accounts.setup_help') }}</p>
                        <div class="form-message">
                            <span data-i18n="accounts.setup_key">{{ __('accounts.setup_key') }}</span>
                            <code class="setup-key" dir="ltr">{{ $setupKey }}</code>
                        </div>
                    @endif
                    <x-account-field name="code" :label="$setupKey ? 'fresh_code' : 'mfa_code'" autocomplete="one-time-code" :maxlength="$setupKey ? 6 : 24" />
                @endif
                <button class="portal-action" type="submit" @disabled($screen === 'register' && $branches->isEmpty()) data-i18n="accounts.{{ $submit }}">{{ __('accounts.'.$submit) }}</button>
            </form>
        @endif
        @if ($screen === 'login')
            <div class="form-actions">
                <a class="text-link" href="{{ route('password.request') }}" data-i18n="accounts.forgot">{{ __('accounts.forgot') }}</a>
                <a class="text-link" href="{{ route('register') }}" data-i18n="accounts.register">{{ __('accounts.register') }}</a>
                <a class="text-link" href="{{ route('office.entry') }}" data-i18n="accounts.office_login">{{ __('accounts.office_login') }}</a>
            </div>
        @endif
        @if ($screen === 'reset_code')
            <a class="text-link" href="{{ route('password.request') }}" data-i18n="accounts.otp_resend">{{ __('accounts.otp_resend') }}</a>
        @endif
    </section>
@endsection

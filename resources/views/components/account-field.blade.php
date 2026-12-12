@props(['name', 'label', 'type' => 'text', 'value' => null, 'autocomplete' => null, 'required' => true])
<label for="account-{{ $name }}">
    <span data-i18n="accounts.{{ $label }}">{{ __('accounts.'.$label) }}</span>
    <span @class(['password-input' => $type === 'password'])>
        <input id="account-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif @required($required) {{ $attributes }}>
        @if ($type === 'password')
            <button type="button" class="password-visibility" data-password-toggle aria-controls="account-{{ $name }}" aria-pressed="false" aria-label="{{ __('accounts.password_show') }}" data-i18n-aria-label="accounts.password_show" hidden>
                <svg aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                    <circle cx="12" cy="12" r="3" />
                    <path class="password-eye-slash" d="m3 3 18 18" />
                </svg>
            </button>
        @endif
    </span>
</label>

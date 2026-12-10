@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="admin-title" data-i18n="portal.admin_settings">{{ __('portal.admin_settings') }}</h1>
        <form class="form-grid" method="post" action="{{ route('portal-admin.settings.update') }}">
            @csrf
            @method('PUT')
            @foreach (['bn', 'en'] as $locale)
                @php($key = 'hero_title_'.$locale)
                <label>
                    <span data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</span>
                    <input name="{{ $key }}" lang="{{ $locale }}" value="{{ old($key, $settings[$key] ?? __('landing.institute', [], $locale)) }}" maxlength="200">
                    @error($key) <small class="field-error">{{ $message }}</small> @enderror
                </label>
            @endforeach
            <label>
                <span data-i18n="portal.support_email">{{ __('portal.support_email') }}</span>
                <input name="support_email" type="email" value="{{ old('support_email', $settings['support_email'] ?? 'help@suchana.bd') }}" maxlength="254" required>
            </label>
            <label>
                <span data-i18n="portal.default_theme">{{ __('portal.default_theme') }}</span>
                <select name="default_theme">
                    @foreach (['light', 'dark'] as $theme)
                        <option value="{{ $theme }}" @selected(old('default_theme', $settings['default_theme'] ?? 'light') === $theme) data-i18n="portal.{{ $theme }}">{{ __('portal.'.$theme) }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span data-i18n="portal.accent_color">{{ __('portal.accent_color') }}</span>
                <select name="accent_color">
                    @foreach (['green', 'blue', 'purple', 'teal'] as $color)
                        <option value="{{ $color }}" @selected(old('accent_color', $settings['accent_color'] ?? 'green') === $color) data-i18n="portal.color_{{ $color }}">{{ __('portal.color_'.$color) }}</option>
                    @endforeach
                </select>
                @error('accent_color') <small class="field-error">{{ $message }}</small> @enderror
            </label>
            @foreach (['whatsapp_url', 'facebook_url', 'youtube_url', 'instagram_url', 'chat_url'] as $key)
                <label>
                    <span data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</span>
                    <input name="{{ $key }}" type="url" value="{{ old($key, $settings[$key] ?? '') }}" maxlength="2048">
                </label>
            @endforeach
            <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
        </form>
    </section>
@endsection

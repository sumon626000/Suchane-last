@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="admin-title" data-i18n="portal.admin_settings">{{ __('portal.admin_settings') }}</h1>
        <a class="portal-action" href="#emergency-settings" data-i18n="portal.emergency_contacts">{{ __('portal.emergency_contacts') }}</a>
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
            @foreach (['whatsapp_url', 'facebook_url', 'youtube_url', 'instagram_url', 'linkedin_url', 'x_url', 'chat_url'] as $key)
                <label>
                    <span data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</span>
                    <input name="{{ $key }}" type="url" value="{{ old($key, $settings[$key] ?? '') }}" maxlength="2048">
                </label>
            @endforeach
            <fieldset class="ebt-fieldset form-grid full-width">
                <legend data-i18n="portal.home_media_settings">{{ __('portal.home_media_settings') }}</legend>
                <a class="text-link full-width" href="{{ route('portal-admin.contents.index', ['section' => 'gallery']) }}" data-i18n="portal.manage_gallery_photos">{{ __('portal.manage_gallery_photos') }}</a>
                @foreach (['home_gallery_enabled', 'home_gallery_autoplay', 'home_social_enabled', 'home_video_enabled'] as $key)
                    <label><span data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</span>
                        <select name="{{ $key }}">
                            <option value="1" @selected((bool) old($key, $settings[$key] ?? true)) data-i18n="portal.media_enabled">{{ __('portal.media_enabled') }}</option>
                            <option value="0" @selected(! (bool) old($key, $settings[$key] ?? true)) data-i18n="portal.media_disabled">{{ __('portal.media_disabled') }}</option>
                        </select>
                    </label>
                @endforeach
                <label><span data-i18n="portal.home_gallery_interval">{{ __('portal.home_gallery_interval') }}</span><input type="number" name="home_gallery_interval" min="3" max="30" value="{{ old('home_gallery_interval', $settings['home_gallery_interval'] ?? 5) }}" required></label>
                <label><span data-i18n="portal.home_video_url">{{ __('portal.home_video_url') }}</span><input type="url" name="home_video_url" maxlength="2048" value="{{ old('home_video_url', $settings['home_video_url'] ?? '') }}"></label>
                @foreach (['bn', 'en'] as $locale)
                    @php($key = 'home_video_label_'.$locale)
                    <label><span data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</span><input name="{{ $key }}" lang="{{ $locale }}" maxlength="160" value="{{ old($key, $settings[$key] ?? __('portal.watch_video', [], $locale)) }}"></label>
                @endforeach
                @foreach ($errors->getMessages() as $field => $messages)
                    @if (str_starts_with($field, 'home_'))
                        @foreach ($messages as $message)<p class="field-error" role="alert">{{ $message }}</p>@endforeach
                    @endif
                @endforeach
            </fieldset>
            <fieldset class="ebt-fieldset portal-stack emergency-editor" id="emergency-settings">
                <legend data-i18n="portal.emergency_contacts">{{ __('portal.emergency_contacts') }}</legend>
                <input type="hidden" name="emergency_contacts_present" value="1">
                @foreach ($errors->getMessages() as $field => $messages)
                    @if (str_starts_with($field, 'emergency_contacts'))
                        @foreach ($messages as $message)<p class="field-error" role="alert">{{ $message }}</p>@endforeach
                    @endif
                @endforeach
                <div class="portal-stack" data-emergency-rows>
                    @foreach (old('emergency_contacts', old('emergency_contacts_present') ? [] : ($settings['emergency_contacts'] ?? config('emergency.contacts'))) as $index => $contact)
                        @include('portal-admin.emergency-row', ['contactIndex' => $index, 'contact' => $contact])
                    @endforeach
                </div>
                <template data-emergency-template>@include('portal-admin.emergency-row', ['contactIndex' => '__INDEX__', 'contact' => ['', '', '']])</template>
                <button class="portal-action" type="button" data-emergency-add data-i18n="portal.add_contact" hidden>{{ __('portal.add_contact') }}</button>
            </fieldset>
            <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
        </form>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/emergency-editor.js') }}?v={{ filemtime(public_path('js/emergency-editor.js')) }}" type="module"></script>
@endpush

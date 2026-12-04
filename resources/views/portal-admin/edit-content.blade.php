@extends('portal-admin.layout')

@section('content')
    @php($heading = $entry->exists ? 'edit_entry' : 'new_entry')
    <section class="panel portal-stack">
        <h1 class="admin-title" data-i18n="portal.{{ $heading }}">{{ __('portal.'.$heading) }}</h1>
        @if ($entry->exists)
            <div class="form-actions">
                <a class="text-link" href="{{ route('portal-admin.contents.preview', $entry) }}" data-i18n="portal.preview">{{ __('portal.preview') }}</a>
                @unless ($entry->archived_at)
                    <form method="post" action="{{ route('portal-admin.contents.archive', $entry) }}">
                        @csrf
                        @method('DELETE')
                        <button class="portal-action" type="submit" data-i18n="portal.archive">{{ __('portal.archive') }}</button>
                    </form>
                @endunless
            </div>
        @endif
        <form class="form-grid" data-cms-entry method="post" enctype="multipart/form-data" action="{{ $entry->exists ? route('portal-admin.contents.update', $entry) : route('portal-admin.contents.store') }}">
            @csrf
            @if ($entry->exists)
                @method('PUT')
                <input type="hidden" name="kind" value="{{ $entry->kind->value }}">
                <p data-i18n="portal.{{ $entry->kind->value }}">{{ __('portal.'.$entry->kind->value) }}</p>
            @else
                <label>
                    <span data-i18n="portal.section">{{ __('portal.section') }}</span>
                    <select name="kind" required>
                        @foreach (App\Support\PortalSection::cases() as $kind)
                            <option value="{{ $kind->value }}" @selected(old('kind', 'notices') === $kind->value) data-i18n="portal.{{ $kind->value }}">{{ __('portal.'.$kind->value) }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label>
                <span data-i18n="portal.slug">{{ __('portal.slug') }}</span>
                <input name="slug" value="{{ old('slug', $entry->slug) }}" maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" required>
                <small data-i18n="portal.slug_help">{{ __('portal.slug_help') }}</small>
                @error('slug') <small class="field-error">{{ $message }}</small> @enderror
            </label>
            @foreach (['bn', 'en'] as $locale)
                <label>
                    <span data-i18n="portal.title_{{ $locale }}">{{ __('portal.title_'.$locale) }}</span>
                    <input name="title_{{ $locale }}" lang="{{ $locale }}" value="{{ old('title_'.$locale, $entry->{'title_'.$locale}) }}" maxlength="200" required>
                    @error('title_'.$locale) <small class="field-error">{{ $message }}</small> @enderror
                </label>
            @endforeach
            @foreach (['bn', 'en'] as $locale)
                <label>
                    <span data-i18n="portal.body_{{ $locale }}">{{ __('portal.body_'.$locale) }}</span>
                    <textarea name="body_{{ $locale }}" lang="{{ $locale }}" rows="8" maxlength="16000">{{ old('body_'.$locale, $entry->{'body_'.$locale}) }}</textarea>
                    @error('body_'.$locale) <small class="field-error">{{ $message }}</small> @enderror
                </label>
            @endforeach
            <label>
                <span data-i18n="portal.destination">{{ __('portal.destination') }}</span>
                <input name="destination_url" type="url" value="{{ old('destination_url', $entry->destination_url) }}" maxlength="2048">
            </label>
            <label>
                <span data-i18n="portal.order">{{ __('portal.order') }}</span>
                <input name="position" type="number" min="0" max="9999" value="{{ old('position', $entry->position ?? 0) }}" required>
            </label>
            @foreach ([App\Support\PortalSection::Management, App\Support\PortalSection::Charter] as $detailedKind)
                @if (! $entry->exists || $entry->kind === $detailedKind)
                    <fieldset class="form-grid full-width" data-for-kind="{{ $detailedKind->value }}">
                        <legend data-i18n="portal.{{ $detailedKind->value }}">{{ __('portal.'.$detailedKind->value) }}</legend>
                        @foreach ($detailedKind->bilingualDetails() as $field)
                            @foreach (['bn', 'en'] as $locale)
                                @php($key = $field.'_'.$locale)
                                <label>
                                    <span data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</span>
                                    <input name="details[{{ $key }}]" lang="{{ $locale }}" value="{{ old('details.'.$key, $entry->details[$key] ?? '') }}" maxlength="{{ $detailedKind === App\Support\PortalSection::Management ? 160 : 500 }}">
                                    @error('details.'.$key) <small class="field-error">{{ $message }}</small> @enderror
                                </label>
                            @endforeach
                        @endforeach
                    </fieldset>
                @endif
            @endforeach
            @if (! $entry->exists || $entry->kind === App\Support\PortalSection::HomeFeature)
                <div class="portal-stack full-width" data-for-kind="home-features">
                    @for ($index = 0; $index < 4; $index++)
                        <fieldset class="form-grid">
                            <legend><span data-i18n="portal.feature_link">{{ __('portal.feature_link') }}</span> {{ $index + 1 }}</legend>
                            @foreach (['label_bn' => 'title_bn', 'label_en' => 'title_en', 'url' => 'destination'] as $field => $label)
                                @php($key = 'details.links.'.$index.'.'.$field)
                                <label>
                                    <span data-i18n="portal.{{ $label }}">{{ __('portal.'.$label) }}</span>
                                    <input name="details[links][{{ $index }}][{{ $field }}]" value="{{ old($key, $entry->details['links'][$index][$field] ?? '') }}" maxlength="{{ $field === 'url' ? 2048 : 180 }}">
                                    @error($key) <small class="field-error">{{ $message }}</small> @enderror
                                </label>
                            @endforeach
                        </fieldset>
                    @endfor
                </div>
            @endif
            @if (! $entry->exists || $entry->kind === App\Support\PortalSection::Research)
                <label data-for-kind="research">
                    <span data-i18n="portal.research_date">{{ __('portal.research_date') }}</span>
                    <input type="date" name="details[research_date]" value="{{ old('details.research_date', $entry->details['research_date'] ?? '') }}">
                </label>
            @endif
            @if (! $entry->exists || $entry->kind === App\Support\PortalSection::Notices)
                <label data-for-kind="notices">
                    <span data-i18n="portal.notice_type">{{ __('portal.notice_type') }}</span>
                    <input name="details[notice_type]" maxlength="40" value="{{ old('details.notice_type', $entry->details['notice_type'] ?? '') }}">
                </label>
            @endif
            <label class="full-width">
                <span data-i18n="portal.upload_files">{{ __('portal.upload_files') }}</span>
                <input type="file" name="files[]" accept="image/jpeg,image/png,image/webp,application/pdf" multiple>
                <x-localized-copy class="upload-help" :bn="__('portal.upload_help', ['size' => $maxUploadKb / 1024], 'bn')" :en="__('portal.upload_help', ['size' => $maxUploadKb / 1024], 'en')" />
                <small data-for-kind="branding" data-i18n="portal.branding_help">{{ __('portal.branding_help') }}</small>
                <small data-for-kind="course-photo branch-photo" data-i18n="portal.catalogue_photo_help">{{ __('portal.catalogue_photo_help') }}</small>
                <small data-for-kind="home-features" data-i18n="portal.feature_icon_help">{{ __('portal.feature_icon_help') }}</small>
                <small data-for-kind="homepage-logos" data-i18n="portal.homepage_logo_help">{{ __('portal.homepage_logo_help') }}</small>
            </label>
            <label>
                <span data-i18n="portal.status">{{ __('portal.status') }}</span>
                <select name="publication">
                    @foreach (['draft', 'publish'] as $status)
                        <option value="{{ $status }}" @selected(old('publication', $entry->published_at && ! $entry->archived_at ? 'publish' : 'draft') === $status) data-i18n="portal.{{ $status }}">{{ __('portal.'.$status) }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span data-i18n="portal.publish_at">{{ __('portal.publish_at') }}</span>
                <input type="datetime-local" name="publish_at" value="{{ old('publish_at', $entry->published_at?->setTimezone('Asia/Dhaka')->format('Y-m-d\TH:i')) }}">
                <small data-i18n="portal.publish_at_help">{{ __('portal.publish_at_help') }}</small>
            </label>
            <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
        </form>
    </section>
    @if ($entry->exists && $entry->assets->isNotEmpty())
        <section class="panel portal-stack">
            <h2 class="panel-heading" data-i18n="portal.media">{{ __('portal.media') }}</h2>
            @foreach ($entry->assets as $asset)
                <article class="asset-editor portal-stack">
                    <x-portal-asset :asset="$asset" />
                    <form method="post" class="form-grid" action="{{ route('portal-admin.contents.assets.update', [$entry, $asset]) }}">
                        @csrf
                        @method('PUT')
                        @foreach ($asset->isImage() ? ['caption_bn', 'caption_en', 'alt_bn', 'alt_en'] : ['caption_bn', 'caption_en'] as $key)
                            <label>
                                <span data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</span>
                                <input name="{{ $key }}" value="{{ $asset->{$key} }}" maxlength="180" @required(str_starts_with($key, 'alt_'))>
                            </label>
                        @endforeach
                        <label>
                            <span data-i18n="portal.order">{{ __('portal.order') }}</span>
                            <input name="position" type="number" min="0" max="9999" value="{{ $asset->position }}" required>
                        </label>
                        <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
                    </form>
                    <form method="post" action="{{ route('portal-admin.contents.assets.remove', [$entry, $asset]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="portal-action" type="submit" data-i18n="portal.remove">{{ __('portal.remove') }}</button>
                    </form>
                </article>
            @endforeach
        </section>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/portal-editor.js') }}?v={{ filemtime(public_path('js/portal-editor.js')) }}" type="module"></script>
@endpush

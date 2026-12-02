@extends('portal-admin.layout')

@section('content')
    @php
        $title = $directory->nameField();
        $heading = $record ? 'edit_record' : 'new_record';
    @endphp
    <section class="panel portal-stack">
        <a class="text-link" href="{{ route('catalogue.directory.index', $directory) }}" data-i18n="catalogue.{{ $directory->value }}">{{ __('catalogue.'.$directory->value) }}</a>
        <h1 class="admin-title" data-i18n="catalogue.{{ $heading }}">{{ __('catalogue.'.$heading) }}</h1>
        <form class="form-grid" method="post" enctype="multipart/form-data" action="{{ $record ? route('catalogue.directory.update', [$directory, $record->id]) : route('catalogue.directory.store', $directory) }}">
            @csrf
            @if ($record)
                @method('PUT')
            @endif
            <x-catalogue-field name="code" :value="old('code', $record->code ?? '')" :maxlength="$directory->photoSection() ? 32 : 24" required />
            <x-catalogue-field name="position" type="number" :value="old('position', $record->position ?? 0)" min="0" max="9999" required />
            @foreach (['bn', 'en'] as $locale)
                @php
                    $name = $title.'_'.$locale;
                @endphp
                <x-catalogue-field :name="$name" :value="old($name, $record->{$name} ?? '')" :lang="$locale" maxlength="200" required />
            @endforeach
            @if (in_array($directory, [App\Support\DirectorySection::Branches, App\Support\DirectorySection::Upazilas], true))
                <label>
                    <span data-i18n="catalogue.district_id">{{ __('catalogue.district_id') }}</span>
                    <select name="district_id" data-campus-district @required($directory === App\Support\DirectorySection::Upazilas)>
                        <option value="" data-i18n="catalogue.choose">{{ __('catalogue.choose') }}</option>
                        @foreach ($districts as $district)
                            <option value="{{ $district->id }}" @selected((string) $district->id === (string) old('district_id', $districtId))
                                data-copy-bn="{{ $district->name_bn }}" data-copy-en="{{ $district->name_en }}">{{ app()->isLocale('en') ? $district->name_en : $district->name_bn }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if ($directory === App\Support\DirectorySection::Branches)
                <label>
                    <span data-i18n="catalogue.upazila_id">{{ __('catalogue.upazila_id') }}</span>
                    <select name="upazila_id" data-campus-upazila>
                        <option value="" data-i18n="catalogue.choose">{{ __('catalogue.choose') }}</option>
                        @foreach ($upazilas as $upazila)
                            <option value="{{ $upazila->id }}" @selected((string) $upazila->id === (string) old('upazila_id', $record->upazila_id ?? ''))
                                data-district="{{ $upazila->district_id }}" data-copy-bn="{{ $upazila->name_bn }}"
                                data-copy-en="{{ $upazila->name_en }}">{{ app()->isLocale('en') ? $upazila->name_en : $upazila->name_bn }}</option>
                        @endforeach
                    </select>
                </label>
                <small class="full-width" data-i18n="catalogue.location_setup">{{ __('catalogue.location_setup') }}</small>
                @foreach (['address_bn', 'address_en'] as $name)
                    <x-catalogue-field :name="$name" type="textarea" :value="old($name, $record->{$name} ?? '')" rows="3" maxlength="2000" />
                @endforeach
                <x-catalogue-field name="phone" type="tel" :value="old('phone', $record->phone ?? '')" maxlength="32" />
                <x-catalogue-field name="email" type="email" :value="old('email', $record->email ?? '')" maxlength="254" />
                <x-catalogue-field name="map_url" type="url" :value="old('map_url', $record->map_url ?? '')" maxlength="2048" />
                <div class="full-width">
                    <small data-i18n="catalogue.map_hint">{{ __('catalogue.map_hint') }}</small>
                    <a class="text-link" target="_blank" rel="noopener noreferrer" data-campus-map-preview hidden
                        data-i18n="portal.open_map">{{ __('portal.open_map') }}</a>
                </div>
            @endif
            @if ($directory === App\Support\DirectorySection::Courses)
                @foreach (['level' => 80, 'duration_bn' => 100, 'duration_en' => 100] as $name => $limit)
                    <x-catalogue-field :name="$name" :value="old($name, $record->{$name} ?? '')" :maxlength="$limit" />
                @endforeach
                @foreach (['summary_bn' => 8000, 'summary_en' => 8000, 'eligibility_bn' => 3000, 'eligibility_en' => 3000] as $name => $limit)
                    <x-catalogue-field :name="$name" type="textarea" :value="old($name, $record->{$name} ?? '')" rows="4" :maxlength="$limit" />
                @endforeach
            @endif
            @if ($directory->photoSection())
                @if ($photo)
                    <div class="full-width catalogue-photo">
                        <x-portal-asset :asset="$photo" />
                        <x-catalogue-checkbox name="remove_photo" :checked="old('remove_photo', false)" />
                    </div>
                @endif
                <x-catalogue-field name="photo" type="file" accept="image/jpeg,image/png,image/webp" />
                <x-catalogue-field name="photo_url" :value="old('photo_url')" maxlength="2048" />
                @if ($directory === App\Support\DirectorySection::Branches)
                    <figure class="full-width catalogue-photo entry-figure" data-campus-photo-preview hidden>
                        <img alt="">
                        <figcaption data-i18n="catalogue.photo_preview">{{ __('catalogue.photo_preview') }}</figcaption>
                    </figure>
                @endif
                <small data-i18n="catalogue.photo_hint">{{ __('catalogue.photo_hint') }}</small>
                <x-catalogue-checkbox name="is_active" :checked="old('is_active', $record->is_active ?? false)" />
            @endif
            <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
        </form>
        @if ($record && ! $directory->photoSection())
            <form method="post" action="{{ route('catalogue.directory.remove', [$directory, $record->id]) }}">
                @csrf
                @method('DELETE')
                <button class="portal-action" type="submit" data-i18n="portal.remove">{{ __('portal.remove') }}</button>
            </form>
        @endif
    </section>
@endsection

@if ($directory === App\Support\DirectorySection::Branches)
    @push('scripts')
        <script type="module" src="{{ asset('js/catalogue-directory.js') }}?v={{ filemtime(public_path('js/catalogue-directory.js')) }}"></script>
    @endpush
@endif

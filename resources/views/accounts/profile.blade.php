@extends('layouts.portal', ['titleBn' => __('accounts.profile', [], 'bn'), 'titleEn' => __('accounts.profile', [], 'en')])

@section('content')
    <section class="panel portal-stack auth-panel">
        <h1 class="panel-heading" data-i18n="accounts.profile">{{ __('accounts.profile') }}</h1>
        @include('accounts.messages')
        <h2 class="admin-title">{{ $account->name }}</h2>
        @if ($account->profile_photo_path)
            <img class="profile-photo" src="{{ route('account.photo') }}" alt="{{ __('accounts.profile_photo') }}" data-i18n-alt="accounts.profile_photo" width="112" height="112">
        @endif
        <dl class="item-details">
            <dt data-i18n="accounts.email">{{ __('accounts.email') }}</dt><dd>{{ $account->email }}</dd>
            @if ($account->username)
                <dt data-i18n="accounts.username">{{ __('accounts.username') }}</dt><dd>{{ $account->username }}</dd>
            @endif
            @if ($account->mobile)
                <dt data-i18n="accounts.mobile">{{ __('accounts.mobile') }}</dt><dd>{{ $account->mobile }}</dd>
            @endif
            @if ($primaryBranch)
                <dt data-i18n="portal.branch_name">{{ __('portal.branch_name') }}</dt>
                <dd><x-localized-copy :bn="$primaryBranch->name_bn" :en="$primaryBranch->name_en" /></dd>
            @endif
        </dl>
        @if ($showCourseSelection)
            <a class="portal-action" href="{{ route('account.dashboard') }}" data-i18n="academic.student">{{ __('academic.student') }}</a>
            <a class="text-link" href="{{ route('account.admission-selection') }}" data-i18n="catalogue.selection">{{ __('catalogue.selection') }}</a>
            <a class="text-link" href="{{ route('account.ebt.index') }}" data-i18n="ebt.my_applications">{{ __('ebt.my_applications') }}</a>
        @endif
        @if ($showTrainerPanel)
            <a class="portal-action" href="{{ route('attendance.trainer') }}" data-i18n="academic.trainer">{{ __('academic.trainer') }}</a>
        @endif
        <form method="post" action="{{ route('account.profile.update') }}" enctype="multipart/form-data" class="form-grid auth-form">
            @csrf
            @method('PUT')
            @php($photoLabel = $account->profile_photo_path ? 'change_profile_photo' : 'add_profile_photo')
            <label class="full-width">
                <span data-i18n="accounts.{{ $photoLabel }}">{{ __('accounts.'.$photoLabel) }}</span>
                <input name="photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="profile-photo-help">
                <small id="profile-photo-help" data-i18n="accounts.profile_photo_help">{{ __('accounts.profile_photo_help') }}</small>
            </label>
            <x-account-field name="name" label="name" :value="old('name', $account->name)" autocomplete="name" maxlength="160" />
            <x-account-field name="email" label="email" type="email" :value="old('email', $account->email)" autocomplete="email" maxlength="254" />
            <x-account-field name="mobile" label="mobile" type="tel" :value="old('mobile', $account->mobile)" autocomplete="tel" maxlength="25" :required="false" />
            <x-account-field name="current_password" label="current_password" type="password" autocomplete="current-password" maxlength="255" :required="false" />
            <x-account-field name="password" label="password" type="password" autocomplete="new-password" :minlength="$passwordMinimum" maxlength="72" :required="false" />
            <x-account-field name="password_confirmation" label="password_confirmation" type="password" autocomplete="new-password" :minlength="$passwordMinimum" maxlength="72" :required="false" />
            <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
        </form>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="portal-action portal-logout" type="submit" data-i18n="accounts.logout">{{ __('accounts.logout') }}</button>
        </form>
    </section>
@endsection

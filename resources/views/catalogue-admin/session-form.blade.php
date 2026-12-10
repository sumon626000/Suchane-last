@extends('portal-admin.layout')

@section('content')
    @php
        $title = $admissionSession ? 'edit_session' : 'new_session';
    @endphp
    <section class="panel portal-stack">
        <a class="text-link" href="{{ $admissionSession ? route('catalogue.sessions.show', $admissionSession->id) : route('catalogue.sessions.index') }}" data-i18n="catalogue.sessions">{{ __('catalogue.sessions') }}</a>
        <h1 class="admin-title" data-i18n="catalogue.{{ $title }}">{{ __('catalogue.'.$title) }}</h1>
        <p data-i18n="catalogue.session_setup_hint">{{ __('catalogue.session_setup_hint') }}</p>
        <form class="form-grid" method="post" action="{{ $admissionSession ? route('catalogue.sessions.update', $admissionSession->id) : route('catalogue.sessions.store') }}">
            @csrf
            @if ($admissionSession)
                @method('PUT')
            @endif
            <x-catalogue-field name="code" :value="old('code', $admissionSession->code ?? '')" maxlength="40" required />
            @foreach (['title_bn', 'title_en'] as $field)
                <x-catalogue-field :name="$field" :value="old($field, $admissionSession->{$field} ?? '')" maxlength="160" required />
            @endforeach
            @foreach (['opens_at', 'closes_at'] as $field)
                @php
                    $date = $admissionSession ? Carbon\CarbonImmutable::parse($admissionSession->{$field}, 'UTC')->setTimezone('Asia/Dhaka')->format('Y-m-d\TH:i') : '';
                @endphp
                <x-catalogue-field :name="$field" type="datetime-local" :value="old($field, $date)" required />
            @endforeach
            <x-catalogue-field name="age_reference_date" type="date" :value="old('age_reference_date', $admissionSession->age_reference_date ?? '')" />
            <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
        </form>
    </section>
@endsection

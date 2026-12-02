@extends('layouts.portal', ['titleBn' => __('catalogue.selection', [], 'bn'), 'titleEn' => __('catalogue.selection', [], 'en')])

@section('content')
    <section class="panel portal-stack auth-panel">
        <h1 class="panel-heading" data-i18n="catalogue.selection">{{ __('catalogue.selection') }}</h1>
        <a class="text-link" href="{{ route('account.dashboard') }}" data-i18n="academic.student">{{ __('academic.student') }}</a>
        @include('accounts.messages')
        @if ($selection)
            <p class="form-message" role="status" data-i18n="catalogue.selection_saved">{{ __('catalogue.selection_saved') }}</p>
            <dl class="item-details">
                @foreach (['branch' => ['portal.branch_name', 'name'], 'course' => ['catalogue.courses', 'title'], 'session' => ['catalogue.sessions', 'title'], 'batch' => ['catalogue.batches', 'title']] as $type => [$label, $field])
                    @if ($selection[$type])
                        <dt data-i18n="{{ $label }}">{{ __($label) }}</dt>
                        <dd><x-localized-copy :bn="$selection[$type]->{$field.'_bn'}" :en="$selection[$type]->{$field.'_en'}" /></dd>
                    @endif
                @endforeach
            </dl>
            <form method="post" action="{{ route('account.ebt.start') }}">
                @csrf
                <button class="portal-action" type="submit" data-i18n="ebt.start">{{ __('ebt.start') }}</button>
            </form>
            <a class="text-link" href="{{ route('account.admission-selection', ['change' => 1]) }}" data-i18n="academic.change_selection">{{ __('academic.change_selection') }}</a>
        @else
            @if ($expired)
                <p class="form-message" data-i18n="catalogue.selection_expired">{{ __('catalogue.selection_expired') }}</p>
            @endif
            @forelse ($offerings as $offering)
                <article class="item-card portal-stack">
                    <h2><x-localized-copy :bn="$offering->course_bn" :en="$offering->course_en" /></h2>
                    <p><x-localized-copy :bn="$offering->session_bn" :en="$offering->session_en" /></p>
                    <a class="text-link" href="{{ route('courses.show', $offering->course_code) }}" data-i18n="portal.course_details">{{ __('portal.course_details') }}</a>
                    @php($options = $batches->get($offering->id, collect()))
                    @if ($options->isEmpty() || $options->contains(fn ($batch) => $batch->occupied < $batch->capacity))
                        @include('portal.offering-selection', ['offering' => $offering, 'options' => $options])
                    @else
                        <p class="metadata" data-i18n="catalogue.batch_unavailable">{{ __('catalogue.batch_unavailable') }}</p>
                    @endif
                </article>
            @empty
                <p data-i18n="catalogue.no_current_offerings">{{ __('catalogue.no_current_offerings') }}</p>
            @endforelse
            {{ $offerings->links('portal.pagination') }}
        @endif
        <a class="portal-action" href="{{ route('courses.index') }}" data-i18n="portal.courses">{{ __('portal.courses') }}</a>
    </section>
@endsection

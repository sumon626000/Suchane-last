@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="admin-title" data-i18n="catalogue.sessions">{{ __('catalogue.sessions') }}</h1>
        @if ($global)
            <a href="{{ route('catalogue.sessions.create') }}" class="portal-action" data-i18n="catalogue.new_session">{{ __('catalogue.new_session') }}</a>
        @endif
        @forelse ($sessions as $session)
            @php
                $status = App\Support\AdmissionCatalogue::sessionState($session);
            @endphp
            <article class="item-card">
                <h2><a href="{{ route('catalogue.sessions.show', $session->id) }}"><x-localized-copy :bn="$session->title_bn" :en="$session->title_en" /></a></h2>
                <span>{{ $session->code }}</span>
                <span class="metadata" data-i18n="catalogue.{{ $status }}">{{ __('catalogue.'.$status) }}</span>
            </article>
        @empty
            <p data-i18n="portal.empty">{{ __('portal.empty') }}</p>
        @endforelse
        {{ $sessions->links('portal.pagination') }}
    </section>
@endsection

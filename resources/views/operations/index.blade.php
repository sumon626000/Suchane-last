@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="operations.title">{{ __('operations.title') }}</h1>
        <dl class="summary-grid">
            @foreach ($health as $key => $available)
                <div>
                    <dt data-i18n="operations.{{ $key }}">{{ __('operations.'.$key) }}</dt>
                    <dd data-i18n="operations.{{ $available ? 'healthy' : 'unhealthy' }}">{{ __('operations.'.($available ? 'healthy' : 'unhealthy')) }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
    <section class="panel portal-stack">
        <h2 class="panel-heading" data-i18n="operations.incidents">{{ __('operations.incidents') }}</h2>
        @forelse ($incidents as $incident)
            <article class="item-card portal-stack">
                <h3 data-i18n="operations.{{ $incident->category }}">{{ __('operations.'.$incident->category) }}</h3>
                @php
                    $state = $incident->resolved_at ? 'resolved' : ($incident->acknowledged_at ? 'acknowledged' : 'open');
                @endphp
                <p>{{ $incident->occurrences }} · <span data-i18n="operations.{{ $state }}">{{ __('operations.'.$state) }}</span> · {{ $incident->checked_at }}</p>
                @if ($state === 'open')
                    <form method="post" action="{{ route('office.operations.acknowledge', $incident->id) }}">
                        @csrf
                        <button class="portal-action" data-i18n="operations.acknowledge">{{ __('operations.acknowledge') }}</button>
                    </form>
                @endif
            </article>
        @empty
            <p data-i18n="operations.no_incidents">{{ __('operations.no_incidents') }}</p>
        @endforelse
    </section>
    <section class="panel portal-stack">
        <h2 class="panel-heading" data-i18n="operations.backups">{{ __('operations.backups') }}</h2>
        <p><x-localized-copy :bn="__('operations.retention', ['days' => $retention], 'bn')" :en="__('operations.retention', ['days' => $retention], 'en')" /></p>
        <form method="post" action="{{ route('office.operations.create') }}">
            @csrf
            <button class="portal-action" data-i18n="operations.create">{{ __('operations.create') }}</button>
        </form>
        @forelse ($backups as $backup)
            <article class="item-card portal-stack">
                <h3><bdi>{{ $backup->id }}</bdi></h3>
                <p><span data-i18n="operations.{{ $backup->schedule_date ? 'scheduled' : 'manual' }}">{{ __('operations.'.($backup->schedule_date ? 'scheduled' : 'manual')) }}</span> · <span data-i18n="operations.{{ $backup->status }}">{{ __('operations.'.$backup->status) }}</span> · {{ $backup->finished_at ?? $backup->created_at }}</p>
                @if ($backup->failure_code)
                    <p data-i18n="operations.{{ $backup->failure_code }}">{{ __('operations.'.$backup->failure_code) }}</p>
                @endif
                @if ($backup->status === 'ready')
                    <p><span data-i18n="operations.files">{{ __('operations.files') }}</span> {{ $backup->file_count }} · <span data-i18n="operations.bytes">{{ __('operations.bytes') }}</span> {{ $backup->byte_count }}</p>
                    <a class="text-link" href="{{ route('office.operations.download', $backup->id) }}" data-i18n="operations.download">{{ __('operations.download') }}</a>
                    <details>
                        <summary data-i18n="operations.remove">{{ __('operations.remove') }}</summary>
                        <form class="form-grid" method="post" action="{{ route('office.operations.delete', $backup->id) }}">
                            @csrf
                            @method('DELETE')
                            <x-account-field name="current_password" label="current_password" type="password" autocomplete="current-password" />
                            <label class="ebt-choice"><input type="checkbox" name="confirm" value="1" required><span data-i18n="operations.confirm">{{ __('operations.confirm') }}</span></label>
                            <div><button class="portal-action" data-i18n="operations.remove">{{ __('operations.remove') }}</button></div>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <p data-i18n="operations.none">{{ __('operations.none') }}</p>
        @endforelse
        {{ $backups->links('portal.pagination') }}
    </section>
    @if ($events->isNotEmpty())
        <section class="panel portal-stack">
            <h2 class="panel-heading" data-i18n="operations.events">{{ __('operations.events') }}</h2>
            <ul class="ebt-instruction-list">
                @foreach ($events as $event)
                    <li><span data-i18n="operations.{{ $event->category }}">{{ __('operations.'.$event->category) }}</span> · <bdi>{{ $event->reference }}</bdi> · {{ $event->created_at }}</li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection

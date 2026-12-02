@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="communications.title">{{ __('communications.title') }}</h1>
        <form class="form-grid" method="get" action="{{ route('office.communications.index') }}">
            <label>
                <span data-i18n="communications.event">{{ __('communications.event') }}</span>
                <select name="event">
                    <option value="" data-i18n="workflow.show_all">{{ __('workflow.show_all') }}</option>
                    @foreach (App\Support\CommunicationOutbox::Events as $option)
                        @php
                            $label = $option === 'support' ? 'support_event' : $option;
                        @endphp
                        <option value="{{ $option }}" @selected(request('event') === $option) data-i18n="communications.{{ $label }}">{{ __('communications.'.$label) }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span data-i18n="communications.template_locale">{{ __('communications.template_locale') }}</span>
                <select name="locale"><option value="bn" @selected($locale === 'bn')>বাংলা</option><option value="en" @selected($locale === 'en')>English</option></select>
            </label>
            <label>
                <span data-i18n="workflow.status">{{ __('workflow.status') }}</span>
                <select name="status">
                    <option value="" data-i18n="workflow.show_all">{{ __('workflow.show_all') }}</option>
                    @foreach (App\Support\CommunicationOutbox::States as $option)
                        <option value="{{ $option }}" @selected(request('status') === $option) data-i18n="communications.{{ $option }}">{{ __('communications.'.$option) }}</option>
                    @endforeach
                </select>
            </label>
            <div><button class="portal-action" data-i18n="workflow.filter">{{ __('workflow.filter') }}</button></div>
        </form>
        <details class="item-card" @if (request('event') || $errors->any()) open @endif>
            <summary data-i18n="communications.template">{{ __('communications.template') }}</summary>
            <form class="form-grid" method="post" action="{{ route('office.communications.template') }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="event" value="{{ $event }}">
                <input type="hidden" name="locale" value="{{ $locale }}">
                <p class="full-width"><span data-i18n="communications.placeholders">{{ __('communications.placeholders') }}</span>
                    @foreach (App\Support\CommunicationOutbox::Variables as $placeholder)
                        @php
                            $variable = '{{'.$placeholder.'}}';
                        @endphp
                        <code>{{ $variable }}</code>
                    @endforeach
                </p>
                <label class="full-width"><span data-i18n="communications.subject">{{ __('communications.subject') }}</span><input name="subject" value="{{ $template->subject ?? __('communications.subject_'.$event, [], $locale) }}" maxlength="220" required></label>
                <label class="full-width"><span data-i18n="communications.message">{{ __('communications.message') }}</span><textarea name="message" rows="6" maxlength="8000" required>{{ $template->message ?? __('communications.body_'.$event, [], $locale) }}</textarea></label>
                <label class="ebt-choice"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($template->is_active ?? true)><span data-i18n="payments.enabled">{{ __('payments.enabled') }}</span></label>
                <div><button class="portal-action" data-i18n="portal.save">{{ __('portal.save') }}</button></div>
            </form>
        </details>
        <details class="item-card portal-stack">
            <summary data-i18n="communications.broadcast">{{ __('communications.broadcast') }}</summary>
            @foreach ($notices as $notice)
                <article class="item-card">
                    <h3><x-localized-copy :bn="$notice->title_bn" :en="$notice->title_en" /></h3>
                    @if ($broadcasts->has($notice->id))
                        <p data-i18n="communications.{{ $broadcasts[$notice->id] }}">{{ __('communications.'.$broadcasts[$notice->id]) }}</p>
                    @else
                        <form class="portal-stack" method="post" action="{{ route('office.communications.broadcast', $notice->id) }}">
                            @csrf
                            <label class="ebt-choice"><input type="checkbox" name="confirmed" value="1" required><span data-i18n="communications.broadcast_confirm">{{ __('communications.broadcast_confirm') }}</span></label>
                            <div><button class="portal-action" data-i18n="communications.broadcast">{{ __('communications.broadcast') }}</button></div>
                        </form>
                    @endif
                </article>
            @endforeach
        </details>
    </section>
    <section class="panel portal-stack">
        <h2 class="panel-heading" data-i18n="communications.delivery">{{ __('communications.delivery') }}</h2>
        @forelse ($deliveries as $delivery)
            @php
                $label = $delivery->event_code === 'support' ? 'support_event' : $delivery->event_code;
            @endphp
            <article class="item-card">
                <h3 data-i18n="communications.{{ $label }}">{{ __('communications.'.$label) }}</h3>
                <p>#{{ $delivery->id }} · {{ $delivery->locale }} · <span data-i18n="communications.{{ $delivery->status }}">{{ __('communications.'.$delivery->status) }}</span></p>
                <p><span data-i18n="communications.attempts">{{ __('communications.attempts') }}</span> {{ $delivery->attempts }} · {{ $delivery->sent_at ?? $delivery->created_at }}</p>
                @if ($delivery->failure_code)
                    <p data-i18n="communications.{{ $delivery->failure_code }}">{{ __('communications.'.$delivery->failure_code) }}</p>
                @endif
                @if (in_array($delivery->status, ['failed', 'uncertain'], true) && $delivery->attempts < 5)
                    <form class="portal-stack" method="post" action="{{ route('office.communications.retry', $delivery->id) }}">
                        @csrf
                        @if ($delivery->status === 'uncertain')
                            <label class="ebt-choice"><input type="checkbox" name="confirmed" value="1" required><span data-i18n="communications.retry_confirmation">{{ __('communications.retry_confirmation') }}</span></label>
                        @endif
                        <div><button class="portal-action" data-i18n="communications.retry">{{ __('communications.retry') }}</button></div>
                    </form>
                @endif
            </article>
        @empty
            <p data-i18n="communications.no_deliveries">{{ __('communications.no_deliveries') }}</p>
        @endforelse
        {{ $deliveries->links('portal.pagination') }}
    </section>
@endsection

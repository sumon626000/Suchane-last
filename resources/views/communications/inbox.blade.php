@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="communications.inbox">{{ __('communications.inbox') }}</h1>
        <form class="form-grid" method="get" action="{{ route('office.communications.inbox') }}">
            <label>
                <span data-i18n="workflow.status">{{ __('workflow.status') }}</span>
                <select name="status">
                    <option value="" data-i18n="workflow.show_all">{{ __('workflow.show_all') }}</option>
                    @foreach (['open', 'resolved', 'archived'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status) data-i18n="communications.{{ $status }}">{{ __('communications.'.$status) }}</option>
                    @endforeach
                </select>
            </label>
            <div><button class="portal-action" data-i18n="workflow.filter">{{ __('workflow.filter') }}</button></div>
        </form>
        @if ($focused)
            <article class="item-card portal-stack">
                <h2>{{ $focused->reference }}</h2>
                <p>{{ $message['name'] ?? '' }} · <a href="mailto:{{ $message['email'] ?? '' }}">{{ $message['email'] ?? '' }}</a></p>
                <p class="entry-text">{{ $message['message'] ?? '' }}</p>
                @if (! empty($message['history']))
                    <h2>{{ app()->isLocale('en') ? 'Ticket history' : 'টিকিটের ইতিহাস' }}</h2>
                    <ol>
                        @foreach ($message['history'] as $event)
                            <li>{{ __('communications.'.$event['from']) }} → {{ __('communications.'.$event['to']) }} · {{ $event['actor'] }}
                                <time datetime="{{ $event['at'] }}">{{ Carbon\CarbonImmutable::parse($event['at'])->tz('Asia/Dhaka')->format('d-m-Y H:i') }}</time>
                            </li>
                        @endforeach
                    </ol>
                @endif
                <form class="form-grid" method="post" action="{{ route('office.communications.status', $focused->id) }}">
                    @csrf
                    @method('PUT')
                    <label>
                        <span data-i18n="workflow.status">{{ __('workflow.status') }}</span>
                        <select name="status">
                            @foreach (['open', 'resolved', 'archived'] as $status)
                                <option value="{{ $status }}" @selected($focused->status === $status) data-i18n="communications.{{ $status }}">{{ __('communications.'.$status) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div><button class="portal-action" data-i18n="portal.save">{{ __('portal.save') }}</button></div>
                </form>
            </article>
        @endif
        @forelse ($items as $item)
            <article class="item-card">
                <a class="text-link" href="{{ route('office.communications.inbox', ['request' => $item->id]) }}">{{ $item->reference }}</a>
                <p data-i18n="communications.{{ $item->status }}">{{ __('communications.'.$item->status) }}</p>
            </article>
        @empty
            <p data-i18n="communications.no_support">{{ __('communications.no_support') }}</p>
        @endforelse
        {{ $items->links('portal.pagination') }}
    </section>
@endsection

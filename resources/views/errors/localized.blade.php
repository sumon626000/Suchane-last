<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $message = __('errors.'.$status, [], $locale);
        if (! is_array($message)) {
            $message = __($status >= 500 ? 'errors.server' : 'errors.client', [], $locale);
        }
    @endphp
    <title>{{ $message['heading'] }} · SMTTI</title>
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body>
    <main class="portal-shell system-error" aria-labelledby="error-heading">
        <div class="content-card">
            <p aria-label="{{ __('errors.status_code', [], $locale) }}">{{ $status }}</p>
            <h1 id="error-heading">{{ $message['heading'] }}</h1>
            <p>{{ $message['message'] }}</p>
            <p>{{ __('operations.reference', [], $locale) }} <bdi>{{ $reference }}</bdi></p>
            @if ($recovery === 'application')
                <p>{{ __('operations.try_again', [], $locale) }}</p>
                <a class="contact-action" href="{{ route('account.ebt.index') }}">{{ __('operations.continue_application', [], $locale) }}</a>
            @elseif ($recovery === 'office')
                <a class="contact-action" href="{{ route('office.dashboard') }}">{{ __('operations.continue_office', [], $locale) }}</a>
            @else
                <a class="contact-action" href="{{ route('home') }}">{{ __('errors.home', [], $locale) }}</a>
            @endif
        </div>
    </main>
</body>
</html>

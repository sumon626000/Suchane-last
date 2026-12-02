@if (session('success'))
    <p class="form-message" role="status">{{ session('success') }}</p>
@endif
@if ($errors->any())
    <div class="form-message is-error" role="alert">
        <strong data-i18n="portal.errors_in_form">{{ __('portal.errors_in_form') }}</strong>
        <ul>
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
        @if ($reference = session('error_reference'))
            <p><span data-i18n="operations.reference">{{ __('operations.reference') }}</span> <bdi>{{ $reference }}</bdi></p>
        @endif
    </div>
@endif

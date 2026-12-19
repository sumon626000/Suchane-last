@extends('layouts.portal', ['titleBn' => __('ebt.title', [], 'bn'), 'titleEn' => __('ebt.title', [], 'en')])

@section('content')
    <div class="portal-stack ebt-workspace">
        <section class="panel portal-stack">
            <div class="form-actions">
                <a class="text-link" href="{{ route('account.ebt.index') }}" data-i18n="ebt.my_applications">{{ __('ebt.my_applications') }}</a>
                <a class="text-link" href="{{ route('account.ebt.preview', $draft->id) }}" data-i18n="ebt.preview">{{ __('ebt.preview') }}</a>
            </div>
            <h1 class="panel-heading" data-i18n="ebt.title">{{ __('ebt.title') }}</h1>
            @include('ebt.metadata')
            @include('accounts.messages')
            <p class="form-message" data-ebt-status role="status" hidden></p>
            <div class="form-message is-error" data-ebt-errors role="alert" tabindex="-1" hidden><ul></ul></div>
            @unless ($editable)
                <p class="form-message" data-i18n="ebt.draft_readonly">{{ __('ebt.draft_readonly') }}</p>
            @endunless
        </section>
        @if ($editable)
            <form id="ebt-details" class="portal-stack" method="post" action="{{ route('account.ebt.update', $draft->id) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="revision" value="{{ $revision }}">
                @include('ebt.personal')
                @include('ebt.addresses')
                <section class="panel portal-stack">
                    <h2 class="panel-heading" data-i18n="ebt.education_section">{{ __('ebt.education_section') }}</h2>
                    <div class="form-grid">
                        <x-ebt-field field="qualification" :value="$data['qualification'] ?? null" maxlength="160" />
                        <x-ebt-field field="passing_year" :value="$data['passing_year'] ?? null" inputmode="numeric" maxlength="4" />
                        <x-ebt-field field="education_session" :value="$data['education_session'] ?? null" maxlength="40" />
                    </div>
                </section>
                @php
                    $bankGenders = array_values(array_filter(App\Support\EbtFields::Genders, $policy->needsBank(...)));
                    $bankVisible = $policy->needsBank($data['gender'] ?? null);
                @endphp
                @if ($bankGenders !== [])
                    <section class="panel portal-stack" data-ebt-bank="{{ implode(' ', $bankGenders) }}" @if (! $bankVisible) hidden @endif>
                        <h2 class="panel-heading" data-i18n="ebt.bank_section">{{ __('ebt.bank_section') }}</h2>
                        <p data-i18n="ebt.bank_help">{{ __('ebt.bank_help') }}</p>
                        <fieldset class="form-grid ebt-fieldset" @disabled(! $bankVisible)>
                            <legend class="visually-hidden" data-i18n="ebt.bank_section">{{ __('ebt.bank_section') }}</legend>
                            <x-ebt-field field="bank_name" :value="$data['bank_name'] ?? null" maxlength="80" autocomplete="off" />
                            <x-ebt-field field="bank_account" :value="$data['bank_account'] ?? null" inputmode="numeric" maxlength="40" autocomplete="off" />
                            <x-ebt-field field="bank_branch" :value="$data['bank_branch'] ?? null" maxlength="80" autocomplete="off" />
                        </fieldset>
                    </section>
                @endif
            </form>
            @include('ebt.documents')
            @include('ebt.instructions')
            <section class="panel portal-stack" data-ebt-field="consent">
                <h2 class="panel-heading" data-i18n="ebt.declaration">{{ __('ebt.declaration') }}</h2>
                <p class="entry-text"><x-localized-copy :bn="$policy->version->declaration_bn" :en="$policy->version->declaration_en" /></p>
                <label class="ebt-choice">
                    <input form="ebt-details" type="checkbox" name="consent" value="1" @checked($draft->consented_at)>
                    <span data-i18n="ebt.consent">{{ __('ebt.consent') }}</span>
                </label>
                <small class="field-error" data-field-error hidden></small>
                <div class="form-actions">
                    <button form="ebt-details" class="portal-action" name="intent" value="save" type="submit" formnovalidate data-i18n="ebt.save">{{ __('ebt.save') }}</button>
                    <button form="ebt-details" class="portal-action" name="intent" value="review" type="submit" data-i18n="ebt.review">{{ __('ebt.review') }}</button>
                    @php
                        $submitLabel = $draft->status === 'correction_requested' ? 'resubmit' : 'submit';
                    @endphp
                    <button form="ebt-details" class="portal-action" name="intent" value="submit" type="submit" data-i18n="workflow.{{ $submitLabel }}">{{ __('workflow.'.$submitLabel) }}</button>
                </div>
                <p class="metadata" data-i18n="ebt.submit_help">আবেদন জমা দিলে এটি অফিসের পর্যালোচনার তালিকায় যাবে।</p>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('js/ebt-application.js') }}?v={{ filemtime(public_path('js/ebt-application.js')) }}"></script>
@endpush

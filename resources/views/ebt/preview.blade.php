@extends(($office ?? false) ? 'portal-admin.layout' : 'layouts.portal', ['titleBn' => __('ebt.preview', [], 'bn'), 'titleEn' => __('ebt.preview', [], 'en')])

@section('content')
    @php
        $documentRoute = ($office ?? false) ? 'office.applications.documents' : 'account.ebt.documents.show';
    @endphp
    <article class="portal-stack ebt-workspace ebt-print">
        <section class="panel portal-stack">
            <div class="form-actions ebt-print-actions">
                @if ($office ?? false)
                    <a class="text-link" href="{{ route('office.applications.index') }}" data-i18n="workflow.applications">{{ __('workflow.applications') }}</a>
                @elseif (in_array($draft->status, ['draft', 'correction_requested'], true))
                    <a class="text-link" href="{{ route('account.ebt.edit', $draft->id) }}" data-i18n="ebt.continue_draft">{{ __('ebt.continue_draft') }}</a>
                @else
                    <a class="text-link" href="{{ route('account.ebt.index') }}" data-i18n="ebt.my_applications">{{ __('ebt.my_applications') }}</a>
                @endif
                <span class="pdf-download-option">
                    <button class="portal-action" type="button" data-ebt-print hidden data-i18n="ebt.print">{{ __('ebt.print') }}</button>
                    <small data-i18n="ebt.pdf_hint">প্রিন্ট ডায়ালগে “Save as PDF” নির্বাচন করুন।</small>
                </span>
            </div>
            <h1 class="panel-heading" data-i18n="ebt.title">{{ __('ebt.title') }}</h1>
            @unless ($office ?? false)
                @include('accounts.messages')
            @endunless
            @include('ebt.metadata')
            <p class="form-message" data-i18n="ebt.{{ $draft->consented_at ? 'preview_ready' : 'preview_draft' }}">{{ __('ebt.'.($draft->consented_at ? 'preview_ready' : 'preview_draft')) }}</p>
        </section>
        <section class="panel portal-stack">
            <h2 class="panel-heading" data-i18n="ebt.personal">{{ __('ebt.personal') }}</h2>
            @if ($documents->has('photo'))
                <img class="ebt-preview-photo" width="115" height="115" src="{{ route($documentRoute, [$draft->id, $documents['photo']->id]) }}" alt="{{ __('ebt.doc_photo') }}" data-i18n-alt="ebt.doc_photo">
            @endif
            <dl class="ebt-preview-data">
                @foreach (['applicant_bn', 'applicant_en', 'father_bn', 'father_en', 'mother_bn', 'mother_en', 'identity_number', 'email', 'mobile', 'blood_group', 'birth_date', 'age', 'nationality', 'religion', 'gender', 'disability', 'overseas_work'] as $field)
                    @php
                        $label = $field === 'identity_number' ? (($data['identity_type'] ?? 'nid') === 'nid' ? 'nid_number' : 'birth_registration_number') : $field;
                        $value = $data[$field] ?? null;
                    @endphp
                    <div>
                        <dt data-i18n="ebt.{{ $label }}">{{ __('ebt.'.$label) }}</dt>
                        @if (is_bool($value) || ($field === 'gender' && $value))
                            @php
                                $option = is_bool($value) ? ($value ? 'yes' : 'no') : $value;
                            @endphp
                            <dd data-i18n="ebt.{{ $option }}">{{ __('ebt.'.$option) }}</dd>
                        @else
                            <dd>{{ $value ?? '—' }}</dd>
                        @endif
                    </div>
                @endforeach
            </dl>
        </section>
        <section class="panel portal-stack">
            <h2 class="panel-heading" data-i18n="ebt.addresses">{{ __('ebt.addresses') }}</h2>
            <div class="catalog-grid">
                @foreach (['present', 'permanent'] as $address)
                    <div class="item-card">
                        <h3 data-i18n="ebt.{{ $address }}">{{ __('ebt.'.$address) }}</h3>
                        @foreach (['bn', 'en'] as $locale)
                            <p lang="{{ $locale }}">
                                {{ implode(', ', array_filter([
                                    $data[$address]['village_'.$locale] ?? null, $data[$address]['post_office_'.$locale] ?? null,
                                    $data['geography'][$address]['upazila_'.$locale] ?? null, $data['geography'][$address]['district_'.$locale] ?? null,
                                ])) ?: '—' }}
                            </p>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>
        <section class="panel portal-stack">
            <h2 class="panel-heading" data-i18n="ebt.education_section">{{ __('ebt.education_section') }}</h2>
            <dl class="ebt-preview-data">
                @foreach (['qualification', 'passing_year', 'education_session'] as $field)
                    <div><dt data-i18n="ebt.{{ $field }}">{{ __('ebt.'.$field) }}</dt><dd>{{ $data[$field] ?? '—' }}</dd></div>
                @endforeach
            </dl>
        </section>
        @if ($policy->needsBank($data['gender'] ?? null))
            <section class="panel portal-stack">
                <h2 class="panel-heading" data-i18n="ebt.bank_section">{{ __('ebt.bank_section') }}</h2>
                <dl class="ebt-preview-data">
                    @foreach (['bank_name', 'bank_account', 'bank_branch'] as $field)
                        <div><dt data-i18n="ebt.{{ $field }}">{{ __('ebt.'.$field) }}</dt><dd>{{ $data[$field] ?? '—' }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif
        @include('ebt.instructions')
        <section class="panel portal-stack">
            <h2 class="panel-heading" data-i18n="ebt.declaration">{{ __('ebt.declaration') }}</h2>
            <p class="entry-text"><x-localized-copy :bn="$policy->version->declaration_bn" :en="$policy->version->declaration_en" /></p>
            @if ($draft->consented_at)
                <p>
                    <span data-i18n="ebt.accepted_at">{{ __('ebt.accepted_at') }}</span>
                    <x-localized-copy :bn="App\Support\LocalizedValues::dateTime($draft->consented_at, App\Support\SiteLanguage::Bangla)" :en="App\Support\LocalizedValues::dateTime($draft->consented_at, App\Support\SiteLanguage::English)" />
                </p>
            @endif
            @if ($documents->has('signature'))
                <img class="ebt-preview-signature" width="100" height="80" src="{{ route($documentRoute, [$draft->id, $documents['signature']->id]) }}" alt="{{ __('ebt.doc_signature') }}" data-i18n-alt="ebt.doc_signature">
            @endif
            <div class="form-actions ebt-print-actions">
                @foreach ($policy->requiredKinds($data) as $kind)
                    @if ($documents->has($kind) && ! in_array($kind, ['photo', 'signature'], true))
                        <a class="text-link" href="{{ route($documentRoute, [$draft->id, $documents[$kind]->id]) }}" target="_blank" rel="noopener" data-i18n="ebt.doc_{{ $kind }}">{{ __('ebt.doc_'.$kind) }}</a>
                    @endif
                @endforeach
            </div>
        </section>
        @include('ebt.workflow')
        @if ($office ?? false)
            <section class="panel portal-stack ebt-print-actions">
                <h2 class="panel-heading" data-i18n="review.before_approval">{{ __('review.before_approval') }}</h2>
                <p>{{ $draft->tracking_number }} · {{ __('workflow.'.App\Support\AdmissionWorkflow::status($draft->status)) }}</p>
                <p><x-localized-copy :bn="__('review.seat_summary', ['capacity' => $policy->offering->capacity, 'reserved' => $policy->offering->reserved_seats], 'bn')" :en="__('review.seat_summary', ['capacity' => $policy->offering->capacity, 'reserved' => $policy->offering->reserved_seats], 'en')" /></p>
                <div class="catalog-grid">
                    <div>
                        <h3 data-i18n="review.application_data">{{ __('review.application_data') }}</h3>
                        <p>{{ $data['applicant_bn'] ?? $data['applicant_en'] ?? '' }}</p>
                        <p>{{ $data['mobile'] ?? '' }}</p>
                        <p>{{ $data['identity_number'] ?? '' }}</p>
                    </div>
                    <div>
                        <h3 data-i18n="review.check_documents">{{ __('review.check_documents') }}</h3>
                        @foreach ($documents as $kind => $document)
                            <a href="{{ route($documentRoute, [$draft->id, $document->id]) }}" target="_blank" rel="noopener">{{ __('ebt.doc_'.$kind) }}</a>
                            @if (str_starts_with($document->media_type, 'image/'))
                                <img src="{{ route($documentRoute, [$draft->id, $document->id]) }}" alt="{{ __('ebt.doc_'.$kind) }}" loading="lazy" style="display:block;max-width:100%;max-height:280px;object-fit:contain">
                            @endif
                        @endforeach
                    </div>
                </div>
                <form method="post" action="{{ route('office.applications.private-note', $draft->id) }}" class="portal-stack">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="previous_note" value="{{ $privateNote }}">
                    <label><span data-i18n="review.private_note">{{ __('review.private_note') }}</span>
                        <textarea name="note" rows="4" maxlength="2000">{{ old('note', $privateNote) }}</textarea>
                    </label>
                    <button class="portal-action" type="submit" data-i18n="review.save_note">{{ __('review.save_note') }}</button>
                </form>
            </section>
        @endif
        @isset($payment)
            @include('ebt.payment')
        @endisset
    </article>
@endsection

@push('scripts')
    @if ($office ?? false)
        <script type="module" src="{{ asset('js/application-review.js') }}"></script>
    @endif
    <script type="module" src="{{ asset('js/ebt-application.js') }}?v={{ filemtime(public_path('js/ebt-application.js')) }}"></script>
@endpush

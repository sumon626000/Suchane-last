@php
    $state = App\Support\AdmissionWorkflow::status($draft->status);
@endphp
@if ($draft->submitted_at)
    <section class="panel portal-stack">
        <h2 class="panel-heading" data-i18n="workflow.status">{{ __('workflow.status') }}</h2>
        <p data-i18n="workflow.{{ $state }}">{{ __('workflow.'.$state) }}</p>
        <div class="form-actions">
            <span data-i18n="workflow.reference">{{ __('workflow.reference') }}</span>
            <bdi id="tracking-reference">{{ $draft->tracking_number }}</bdi>
            @unless ($office ?? false)
                <button class="portal-action" type="button" data-ebt-copy-reference hidden data-i18n="workflow.copy">{{ __('workflow.copy') }}</button>
                <span data-ebt-copy-status role="status"></span>
            @endunless
        </div>
        @unless ($office ?? false)
            <p data-i18n="workflow.next_{{ $state }}">{{ __('workflow.next_'.$state) }}</p>
            @isset($delivery)
                <p class="metadata">
                    <span data-i18n="communications.application_student">{{ __('communications.application_student') }}</span>
                    · <span data-i18n="communications.{{ $delivery }}">{{ __('communications.'.$delivery) }}</span>
                </p>
            @endisset
        @endunless
    </section>
@endif
@if ($office ?? false)
    @if ($transitions !== [])
        <section class="panel portal-stack ebt-print-actions">
            <form method="post" action="{{ route('office.applications.update', $draft->id) }}" class="form-grid">
                @csrf
                @method('PUT')
                <input type="hidden" name="revision" value="{{ $revision }}">
                <label>
                    <span data-i18n="workflow.status">{{ __('workflow.status') }}</span>
                    <select name="status" required>
                        <option value="" data-i18n="ebt.choose">{{ __('ebt.choose') }}</option>
                        @foreach ($transitions as $transition)
                            <option value="{{ $transition }}" data-i18n="workflow.{{ $transition }}">{{ __('workflow.'.$transition) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span data-i18n="workflow.reason">{{ __('workflow.reason') }}</span>
                    <textarea name="note" rows="3" maxlength="1000">{{ old('note') }}</textarea>
                    <select data-correction-template data-i18n-aria-label="review.correction_template" aria-label="{{ __('review.correction_template') }}">
                        <option value="" data-i18n="review.choose_template">{{ __('review.choose_template') }}</option>
                        <option data-i18n="review.address_template">{{ __('review.address_template') }}</option>
                        <option data-i18n="review.identity_template">{{ __('review.identity_template') }}</option>
                        <option data-i18n="review.photo_template">{{ __('review.photo_template') }}</option>
                    </select>
                </label>
                <label class="full-width">
                    <span data-i18n="review.correction_items">{{ __('review.correction_items') }}</span>
                    <textarea name="correction_items" rows="3" maxlength="500" data-i18n-placeholder="review.items_hint" placeholder="{{ __('review.items_hint') }}">{{ old('correction_items') }}</textarea>
                </label>
                <div class="full-width"><button class="portal-action" type="submit" data-i18n="workflow.decision">{{ __('workflow.decision') }}</button></div>
            </form>
        </section>
    @endif
@elseif ($draft->consented_at && in_array($draft->status, ['draft', 'correction_requested'], true))
    <form class="panel form-actions ebt-print-actions" method="post" action="{{ route('account.ebt.submit', $draft->id) }}">
        @csrf
        <input type="hidden" name="submission" value="{{ $draft->status === 'draft' ? 'initial' : 'correction' }}">
        @if ($draft->status === 'correction_requested')
            <input type="hidden" name="review_revision" value="{{ $history->first()?->id }}">
        @endif
        @php
            $submitLabel = $draft->status === 'draft' ? 'submit' : 'resubmit';
        @endphp
        <button class="portal-action" type="submit" data-i18n="workflow.{{ $submitLabel }}">{{ __('workflow.'.$submitLabel) }}</button>
    </form>
@endif
@if ($history->isNotEmpty())
    <section class="panel portal-stack ebt-print-actions">
        <h2 class="panel-heading" data-i18n="workflow.history">{{ __('workflow.history') }}</h2>
        <ol class="ebt-instruction-list">
            @foreach ($history as $event)
                @php
                    $result = App\Support\AdmissionWorkflow::status($event->resulting_status);
                @endphp
                <li>
                    <strong data-i18n="workflow.{{ $result }}">{{ __('workflow.'.$result) }}</strong>
                    @if ($office ?? false)
                        · {{ $event->reviewer_name }}
                    @endif
                    · {{ Carbon\CarbonImmutable::parse($event->created_at, 'UTC')->tz('Asia/Dhaka')->format('d-m-Y H:i') }}
                    @if ($event->note && (($office ?? false) || in_array($result, ['cancelled', 'correction_requested'], true)))
                        <p class="entry-text">{{ $event->note }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
@endif

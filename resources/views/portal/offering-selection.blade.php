<form class="form-field" method="post" action="{{ route('account.admission-selection.store') }}">
    @csrf
    <input type="hidden" name="offering_id" value="{{ $offering->id }}">
    <input type="hidden" name="branch_id" value="{{ $offering->branch_id }}">
    <input type="hidden" name="course_id" value="{{ $offering->course_id }}">
    <input type="hidden" name="session_id" value="{{ $offering->admission_session_id }}">
    @if ($options->isNotEmpty())
        <label>
            <span data-i18n="catalogue.batches">{{ __('catalogue.batches') }}</span>
            <select name="batch_id" required>
                <option value="" data-i18n="catalogue.choose">{{ __('catalogue.choose') }}</option>
                @foreach ($options as $batch)
                    <option value="{{ $batch->id }}" @disabled($batch->occupied >= $batch->capacity)
                        @selected((string) $offering->id === (string) old('offering_id') && (string) $batch->id === (string) old('batch_id'))
                        data-copy-bn="{{ $batch->title_bn }}" data-copy-en="{{ $batch->title_en }}">{{ app()->isLocale('en') ? $batch->title_en : $batch->title_bn }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <button class="portal-action" type="submit" data-i18n="catalogue.check_selection">{{ __('catalogue.check_selection') }}</button>
</form>

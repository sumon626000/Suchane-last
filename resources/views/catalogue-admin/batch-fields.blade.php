@php
    $useOld = (string) old('editing_batch', 'none') === (string) ($batch->id ?? 'new');
@endphp
<input type="hidden" name="editing_batch" value="{{ $batch->id ?? 'new' }}">
@foreach (['code' => 32, 'title_bn' => 160, 'title_en' => 160] as $field => $limit)
    <x-catalogue-field :name="$field" :value="$useOld ? old($field) : ($batch->{$field} ?? '')" :maxlength="$limit" required />
@endforeach
<x-catalogue-field name="capacity" :value="$useOld ? old('capacity') : ($batch->capacity ?? '')" inputmode="numeric" required />
@foreach (['schedule_bn', 'schedule_en'] as $field)
    <x-catalogue-field :name="$field" type="textarea" :value="$useOld ? old($field) : ($batch->{$field} ?? '')" rows="3" maxlength="2000" />
@endforeach
<label>
    <span data-i18n="catalogue.trainer_id">{{ __('catalogue.trainer_id') }}</span>
    <select name="trainer_id">
        <option value="" data-i18n="catalogue.no_trainer">{{ __('catalogue.no_trainer') }}</option>
        @foreach ($trainers as $trainer)
            <option value="{{ $trainer->id }}" @selected((string) $trainer->id === (string) ($useOld ? old('trainer_id') : ($batch->trainer_id ?? '')))>{{ $trainer->name }}</option>
        @endforeach
    </select>
</label>
<x-catalogue-checkbox name="is_active" :checked="$useOld ? old('is_active', false) : ($batch->is_active ?? false)" />
<button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>

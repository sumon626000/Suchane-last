<div class="item-card portal-stack" data-emergency-row>
    @foreach ([1 => 'contact_name_bn', 2 => 'contact_name_en', 0 => 'contact_number'] as $part => $label)
        <label>
            <span data-i18n="portal.{{ $label }}">{{ __('portal.'.$label) }}</span>
            <input name="emergency_contacts[{{ $contactIndex }}][{{ $part }}]" value="{{ $contact[$part] ?? '' }}" type="{{ $part === 0 ? 'tel' : 'text' }}" maxlength="{{ $part === 0 ? 16 : 160 }}" @if ($part === 0) dir="ltr" @else lang="{{ $part === 1 ? 'bn' : 'en' }}" @endif required>
        </label>
    @endforeach
    <button class="text-link" type="button" data-emergency-remove data-i18n="portal.remove_contact" hidden>{{ __('portal.remove_contact') }}</button>
</div>

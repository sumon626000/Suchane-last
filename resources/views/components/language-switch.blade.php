@php
    $current = \App\Support\SiteLanguage::from(app()->getLocale());
    $target = $current->other();
@endphp

<form
    action="{{ route('language.update', $target->value) }}"
    method="post"
    data-language-form
    data-bn-action="{{ route('language.update', 'bn') }}"
    data-en-action="{{ route('language.update', 'en') }}"
>
    @csrf
    @if (request()->routeIs('office.*', 'portal-admin.*', 'catalogue.*'))
        <input type="hidden" name="area" value="office">
    @endif
    <button type="submit" aria-label="{{ __('landing.language') }}: {{ $target->label() }}">
        <span lang="{{ $target->value }}">{{ $target->label() }}</span>
    </button>
</form>

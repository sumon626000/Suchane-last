@php
    $channels = ['whatsapp' => 'portal.whatsapp_url', 'facebook' => 'portal.facebook_url', 'support' => 'communications.quick_support'];
@endphp
<nav class="quick-contact" aria-label="{{ __('communications.quick_contact') }}" data-i18n-aria-label="communications.quick_contact">
    @foreach ($channels as $channel => $label)
        @php
            $url = $channel === 'support' ? null : ($settings[$channel.'_url'] ?? null);
            $parameters = $channel === 'support' ? ['section' => 'contact'] : ['section' => 'contact', 'channel' => $channel];
        @endphp
        <a class="quick-contact__button quick-contact__button--{{ $channel }}"
            href="{{ filled($url) ? $url : route('portal.section', $parameters).'#support-form' }}"
            @if ($channel === 'support' && ! request()->is('contact')) data-open-support @endif
            @if (filled($url)) target="_blank" rel="noopener noreferrer" @endif
            title="{{ __($label) }}" aria-label="{{ __($label) }}" data-i18n-aria-label="{{ $label }}">
            <span class="quick-contact__icon" aria-hidden="true">@if ($channel === 'facebook')f @elseif ($channel === 'whatsapp')☎@endif</span>
        </a>
    @endforeach
</nav>

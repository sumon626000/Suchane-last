<section class="panel portal-stack" id="support-form">
    <h2 class="panel-heading" data-i18n="communications.support">{{ __('communications.support') }}</h2>
    @if (in_array(request()->query('channel'), ['whatsapp', 'facebook'], true))
        <p data-i18n="communications.social_support">{{ __('communications.social_support') }}</p>
    @endif
    @include('accounts.messages')
    <form class="form-grid" method="post" action="{{ route('support.store') }}">
        @csrf
        <x-account-field name="name" label="name" :value="old('name')" maxlength="160" autocomplete="name" />
        <x-account-field name="email" label="email" type="email" :value="old('email')" maxlength="254" autocomplete="email" />
        <label class="full-width"><span data-i18n="communications.message">{{ __('communications.message') }}</span><textarea name="message" rows="5" minlength="10" maxlength="5000" required></textarea></label>
        <div><button class="portal-action" data-i18n="communications.send">{{ __('communications.send') }}</button></div>
    </form>
</section>

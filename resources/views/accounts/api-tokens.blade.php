@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="api_contract.title">{{ __('api_contract.title') }}</h1>
        @if ($secret)
            <div class="form-message">
                <p data-i18n="api_contract.secret">{{ __('api_contract.secret') }}</p>
                <code class="academic-code" data-token-secret>{{ $secret }}</code>
            </div>
        @endif
        @if ($abilities !== [])
            <form class="form-grid" method="post" action="{{ route('office.api-tokens.store') }}">
                @csrf
                <label><span data-i18n="api_contract.label">{{ __('api_contract.label') }}</span><input name="label" maxlength="80" required></label>
                <label><span data-i18n="api_contract.hours">{{ __('api_contract.hours') }}</span><input name="hours" type="number" min="1" max="24" value="4" required></label>
                @foreach ($abilities as $ability)
                    @php
                        $abilityLabel = str_replace('.', '_', $ability);
                    @endphp
                    <label class="ebt-choice"><input type="checkbox" name="abilities[]" value="{{ $ability }}"><span data-i18n="api_contract.{{ $abilityLabel }}">{{ __('api_contract.'.$abilityLabel) }}</span></label>
                @endforeach
                <x-account-field name="current_password" label="current_password" type="password" autocomplete="current-password" />
                <div><button class="portal-action" data-i18n="api_contract.issue">{{ __('api_contract.issue') }}</button></div>
            </form>
        @endif
    </section>
    <section class="panel portal-stack">
        @forelse ($tokens as $token)
            @php
                $expired = $token->expires_at <= now()->toDateTimeString();
            @endphp
            <article class="item-card portal-stack">
                <h2>{{ $token->label ?? '#'.$token->id }}</h2>
                <p><span data-i18n="api_contract.expires_at">{{ __('api_contract.expires_at') }}</span> {{ $token->expires_at }} · <span data-i18n="api_contract.last_used">{{ __('api_contract.last_used') }}</span> {{ $token->last_used_at ?? '—' }}</p>
                @if ($token->revoked_at)
                    <p data-i18n="api_contract.revoked">{{ __('api_contract.revoked') }}</p>
                @elseif ($expired)
                    <p data-i18n="api_contract.expired">{{ __('api_contract.expired') }}</p>
                @else
                    <form method="post" action="{{ route('office.api-tokens.destroy', $token->id) }}">
                        @csrf
                        @method('DELETE')
                        <button class="portal-action" data-i18n="api_contract.revoke">{{ __('api_contract.revoke') }}</button>
                    </form>
                @endif
                <ul>
                    @foreach (app(App\Support\AccountApiTokens::class)->abilities($token) as $ability)
                        @php
                            $abilityLabel = str_replace('.', '_', $ability);
                        @endphp
                        <li data-i18n="api_contract.{{ $abilityLabel }}">{{ __('api_contract.'.$abilityLabel) }}</li>
                    @endforeach
                </ul>
            </article>
        @empty
            <p data-i18n="api_contract.none">{{ __('api_contract.none') }}</p>
        @endforelse
        {{ $tokens->links('portal.pagination') }}
    </section>
@endsection

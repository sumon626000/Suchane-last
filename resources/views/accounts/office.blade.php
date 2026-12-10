@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="admin-title" data-i18n="accounts.{{ $screen }}">{{ __('accounts.'.$screen) }}</h1>

        @if ($screen === 'office_dashboard')
            @if ($summary !== null)
                @php
                    $statLabels = ['courses' => 'portal.courses', 'branches' => 'portal.branches'];
                @endphp
                <dl class="summary-grid">
                    @foreach ($summary as $key => $total)
                        @php
                            $label = $statLabels[$key] ?? 'accounts.summary_'.$key;
                        @endphp
                        <div class="item-card">
                            <dt data-i18n="{{ $label }}">{{ __($label) }}</dt>
                            <dd>{{ number_format($total) }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
            @if ($paymentCount !== null || $operations !== null)
                <dl class="summary-grid">
                    @if ($paymentCount !== null)
                        <div class="item-card">
                            <dt><a href="{{ route('office.payments.index') }}" data-i18n="accounts.summary_payments">{{ __('accounts.summary_payments') }}</a></dt>
                            <dd>{{ number_format($paymentCount) }}</dd>
                        </div>
                    @endif
                    @if ($operations !== null)
                        <div class="item-card">
                            <dt><a href="{{ route('office.operations.index') }}" data-i18n="accounts.summary_incidents">{{ __('accounts.summary_incidents') }}</a></dt>
                            <dd>{{ number_format($operations['incidents']) }}</dd>
                        </div>
                        <div class="item-card">
                            <dt data-i18n="accounts.summary_backup">{{ __('accounts.summary_backup') }}</dt>
                            @if ($operations['backup_at'])
                                <dd><time datetime="{{ $operations['backup_at']->toAtomString() }}">{{ $operations['backup_at']->format('d-m-Y H:i') }}</time></dd>
                            @else
                                <dd data-i18n="accounts.summary_backup_none">{{ __('accounts.summary_backup_none') }}</dd>
                            @endif
                        </div>
                    @endif
                </dl>
            @endif
            <div class="service-grid">
                @can('review-applications')
                    <a class="service-card" href="{{ route('office.applications.index', ['status' => 'pending']) }}">{{ __('review.pending') }}</a>
                    <a class="service-card" href="{{ route('office.applications.index', ['assigned' => 'mine']) }}">{{ __('review.mine_workload') }}</a>
                @endcan
                @can('manage-portal-content')
                    <a class="service-card" href="{{ route('portal-admin.contents.index') }}" data-i18n="portal.admin_title">{{ __('portal.admin_title') }}</a>
                @endcan
                @if ($manageAccounts)
                    <a class="service-card" href="{{ route('office.users') }}" data-i18n="accounts.office_accounts">{{ __('accounts.office_accounts') }}</a>
                @endif
                @can('view-office-audit')
                    <a class="service-card" href="{{ route('office.audit') }}" data-i18n="accounts.office_audit">{{ __('accounts.office_audit') }}</a>
                @endcan
                <a class="service-card" href="{{ route('office.settings') }}" data-i18n="accounts.office_settings">{{ __('accounts.office_settings') }}</a>
            </div>
        @endif

        @if ($screen === 'office_settings')
            @can('manage-portal-content')
                <a class="portal-action" href="{{ route('portal-admin.settings.edit') }}" data-i18n="portal.appearance_settings">{{ __('portal.appearance_settings') }}</a>
            @endcan
            @foreach (['email' => 'change_email', 'password' => 'change_password', 'recovery' => 'rotate_codes'] as $action => $label)
                <details class="item-card">
                    <summary data-i18n="accounts.{{ $label }}">{{ __('accounts.'.$label) }}</summary>
                    <form method="post" action="{{ route('office.settings.update') }}" class="form-grid">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="action" value="{{ $action }}">
                        @if ($action === 'email')
                            <x-account-field name="email" label="email" type="email" :value="old('email', $account->email)" autocomplete="email" maxlength="254" />
                        @elseif ($action === 'password')
                            <x-account-field name="password" label="password_new" type="password" autocomplete="new-password" minlength="12" maxlength="72" />
                            <x-account-field name="password_confirmation" label="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" />
                        @endif
                        <x-account-field name="current_password" label="current_password" type="password" autocomplete="current-password" maxlength="160" />
                        <x-account-field name="code" label="fresh_code" autocomplete="one-time-code" inputmode="numeric" maxlength="6" />
                        <button class="portal-action" type="submit" data-i18n="accounts.{{ $label }}">{{ __('accounts.'.$label) }}</button>
                    </form>
                </details>
            @endforeach
        @endif

        @if ($screen === 'office_accounts')
            <form method="get" action="{{ route('office.users') }}" class="form-grid">
                <x-account-field name="search" label="search_accounts" :value="$filters['search'] ?? ''" :required="false" maxlength="120" />
                <label>
                    <span data-i18n="portal.status">{{ __('portal.status') }}</span>
                    <select name="status">
                        <option value="" data-i18n="accounts.all_accounts">{{ __('accounts.all_accounts') }}</option>
                        @foreach (['active', 'inactive'] as $status)
                            <option value="{{ $status }}" data-i18n="accounts.{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('accounts.'.$status) }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($branches->isNotEmpty())
                    <label>
                        <span data-i18n="portal.branch_name">{{ __('portal.branch_name') }}</span>
                        <select name="branch">
                            <option value="" data-i18n="accounts.all_branches">{{ __('accounts.all_branches') }}</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" data-copy-bn="{{ $branch->name_bn }}" data-copy-en="{{ $branch->name_en }}" @selected((string) $branch->id === ($filters['branch'] ?? ''))>{{ app()->isLocale('en') ? $branch->name_en : $branch->name_bn }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <button class="portal-action" type="submit" data-i18n="portal.filter">{{ __('portal.filter') }}</button>
            </form>
            @forelse ($accounts as $account)
                <article class="item-card portal-stack">
                    <div>
                        <h2>{{ $account->name }}</h2>
                        <span>{{ $account->email }}</span>
                        @if ($account->mobile)
                            <span>{{ $account->mobile }}</span>
                        @endif
                        @if ($branch = $branches->get($account->primary_branch_id))
                            <x-localized-copy :bn="$branch->name_bn" :en="$branch->name_en" />
                        @endif
                        <span class="metadata" data-i18n="accounts.{{ $account->is_active ? 'active' : 'inactive' }}">{{ __('accounts.'.($account->is_active ? 'active' : 'inactive')) }}</span>
                    </div>
                    <div class="form-actions">
                        <form method="post" action="{{ route('office.users.update', $account) }}">
                            @csrf
                            @method('PUT')
                            <button class="portal-action" name="action" value="{{ $account->is_active ? 'deactivate' : 'activate' }}" data-i18n="accounts.{{ $account->is_active ? 'deactivate' : 'activate' }}">{{ __('accounts.'.($account->is_active ? 'deactivate' : 'activate')) }}</button>
                        </form>
                        @if ($account->is_active)
                            <form method="post" action="{{ route('office.users.update', $account) }}">
                                @csrf
                                @method('PUT')
                                <button class="portal-action" name="action" value="reset" data-i18n="accounts.send_reset">{{ __('accounts.send_reset') }}</button>
                            </form>
                        @endif
                    </div>
                    @if ($global)
                        <details>
                            <summary data-i18n="accounts.role">{{ __('accounts.role') }}</summary>
                            <form method="post" action="{{ route('office.users.update', $account) }}" class="form-grid">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="action" value="role">
                                <label>
                                    <span data-i18n="accounts.role">{{ __('accounts.role') }}</span>
                                    <select name="role" required>
                                        @foreach (['student', 'trainer', 'portal-editor', 'branch-manager'] as $role)
                                            <option value="{{ $role }}" data-i18n="accounts.role-{{ $role }}">{{ __('accounts.role-'.$role) }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label>
                                    <span data-i18n="accounts.branch">{{ __('accounts.branch') }}</span>
                                    <select name="branch_id">
                                        <option value="" data-i18n="accounts.branch">{{ __('accounts.branch') }}</option>
                                        @foreach ($branches->where('is_active', true) as $branch)
                                            <option value="{{ $branch->id }}" data-copy-bn="{{ $branch->name_bn }}" data-copy-en="{{ $branch->name_en }}">{{ app()->isLocale('en') ? $branch->name_en : $branch->name_bn }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
                            </form>
                        </details>
                        @unless ($account->is_active)
                            <details>
                                <summary data-i18n="accounts.delete">{{ __('accounts.delete') }}</summary>
                                <form method="post" action="{{ route('office.users.remove', $account) }}" class="form-grid">
                                    @csrf
                                    @method('DELETE')
                                    <x-account-field name="current_password" label="current_password" type="password" autocomplete="current-password" maxlength="160" />
                                    <label class="field-checkbox">
                                        <input type="checkbox" name="confirmation" value="yes" required>
                                        <span data-i18n="accounts.confirm_delete">{{ __('accounts.confirm_delete') }}</span>
                                    </label>
                                    <button class="portal-action" type="submit" data-i18n="accounts.delete">{{ __('accounts.delete') }}</button>
                                </form>
                            </details>
                        @endunless
                    @endif
                </article>
            @empty
                <p data-i18n="portal.empty">{{ __('portal.empty') }}</p>
            @endforelse
            {{ $accounts->links('portal.pagination') }}
        @endif

        @if ($screen === 'office_audit')
            <div class="table-scroll" tabindex="0" role="region" aria-label="{{ __('accounts.office_audit') }}" data-i18n-aria-label="accounts.office_audit">
                <table class="admin-table">
                    <thead><tr>
                        @foreach (['event', 'actor', 'date', 'request_reference'] as $column)
                            <th scope="col" data-i18n="accounts.{{ $column }}">{{ __('accounts.'.$column) }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($events as $event)
                            @php
                                $date = Carbon\CarbonImmutable::parse($event->created_at, 'UTC')->setTimezone('Asia/Dhaka');
                                $translation = 'accounts.audit_'.str_replace('.', '_', $event->action);
                            @endphp
                            <tr>
                                <td data-i18n="{{ $translation }}">{{ Lang::has($translation) ? __($translation) : $event->action }}</td>
                                <td>{{ $event->actor_id ?? '—' }}</td>
                                <td><time datetime="{{ $date->toAtomString() }}">{{ $date->format('Y-m-d H:i') }}</time></td>
                                <td>{{ $event->request_reference ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $events->links('portal.pagination') }}
        @endif
    </section>
@endsection

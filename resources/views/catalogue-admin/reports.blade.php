@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="admin-title" data-i18n="catalogue.reports">{{ __('catalogue.reports') }}</h1>
        <form class="form-grid" method="get" action="{{ route('catalogue.reports.index') }}">
            <label>
                <span data-i18n="portal.branch_name">{{ __('portal.branch_name') }}</span>
                <select name="branch">
                    <option value="" data-i18n="accounts.all_branches">{{ __('accounts.all_branches') }}</option>
                    @foreach ($options as $branch)
                        <option value="{{ $branch->id }}" @selected($branch->id === $selected)
                            data-copy-bn="{{ $branch->name_bn }}" data-copy-en="{{ $branch->name_en }}">{{ app()->isLocale('en') ? $branch->name_en : $branch->name_bn }}</option>
                    @endforeach
                </select>
            </label>
            <button class="portal-action" type="submit" data-i18n="portal.filter">{{ __('portal.filter') }}</button>
        </form>
        <div class="form-actions">
            @foreach (['totals', 'students', 'applications'] as $dataset)
                <a class="portal-action" href="{{ route('catalogue.reports.export', ['dataset' => $dataset, 'branch' => $selected ?: null]) }}">
                    <span data-i18n="catalogue.{{ $dataset }}">{{ __('catalogue.'.$dataset) }}</span>&nbsp;CSV
                </a>
            @endforeach
        </div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="{{ __('catalogue.reports') }}">
            <table class="admin-table">
                <thead><tr>
                    <th scope="col" data-i18n="portal.branch_name">{{ __('portal.branch_name') }}</th>
                    <th scope="col" data-i18n="catalogue.students">{{ __('catalogue.students') }}</th>
                    <th scope="col" data-i18n="catalogue.applications">{{ __('catalogue.applications') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <th scope="row"><x-localized-copy :bn="$item->name_bn" :en="$item->name_en" /></th>
                            <td>{{ $item->student_total }}</td>
                            <td>{{ $item->application_total }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" data-i18n="portal.empty">{{ __('portal.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $items->links('portal.pagination') }}
    </section>
@endsection

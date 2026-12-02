@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="admin-title" data-i18n="portal.admin_contents">{{ __('portal.admin_contents') }}</h1>
        <a class="portal-action" href="{{ route('portal-admin.contents.create') }}" data-i18n="portal.new_entry">{{ __('portal.new_entry') }}</a>
        <form method="get" action="{{ route('portal-admin.contents.index') }}" class="form-actions">
            <label class="form-field">
                <span data-i18n="portal.section">{{ __('portal.section') }}</span>
                <select name="section">
                    <option value="" data-i18n="portal.all_sections">{{ __('portal.all_sections') }}</option>
                    @foreach (App\Support\PortalSection::cases() as $kind)
                        <option value="{{ $kind->value }}" @selected($section === $kind) data-i18n="portal.{{ $kind->value }}">{{ __('portal.'.$kind->value) }}</option>
                    @endforeach
                </select>
            </label>
            <button class="portal-action" type="submit" data-i18n="portal.filter">{{ __('portal.filter') }}</button>
        </form>
        @if ($entries->isNotEmpty())
            <div class="table-scroll" tabindex="0" role="region" aria-label="{{ __('portal.admin_contents') }}" data-i18n-aria-label="portal.admin_contents">
                <table class="admin-table">
                    <thead><tr>
                        @foreach (['title', 'section', 'status', 'actions'] as $key)
                            <th scope="col" data-i18n="portal.{{ $key }}">{{ __('portal.'.$key) }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            @php($status = $entry->archived_at ? 'archived' : ($entry->isPublished() ? 'published' : ($entry->published_at ? 'scheduled' : 'draft')))
                            <tr>
                                <th scope="row"><x-localized-copy :bn="$entry->title_bn" :en="$entry->title_en" /></th>
                                <td data-i18n="portal.{{ $entry->kind->value }}">{{ __('portal.'.$entry->kind->value) }}</td>
                                <td data-i18n="portal.{{ $status }}">{{ __('portal.'.$status) }}</td>
                                <td><a class="text-link" href="{{ route('portal-admin.contents.edit', $entry) }}" data-i18n="portal.edit">{{ __('portal.edit') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $entries->links('portal.pagination') }}
        @else
            <p data-i18n="portal.empty">{{ __('portal.empty') }}</p>
        @endif
    </section>
@endsection

@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="admin-title" data-i18n="catalogue.{{ $directory->value }}">{{ __('catalogue.'.$directory->value) }}</h1>
        @if ($canCreate)
            <a class="portal-action" href="{{ route('catalogue.directory.create', $directory) }}" data-i18n="catalogue.new_record">{{ __('catalogue.new_record') }}</a>
        @endif
        @if ($records->isNotEmpty())
            <div class="table-scroll" tabindex="0" role="region" aria-label="{{ __('catalogue.'.$directory->value) }}">
                <table class="admin-table">
                    <thead><tr>
                        <th scope="col" data-i18n="catalogue.code">{{ __('catalogue.code') }}</th>
                        <th scope="col" data-i18n="portal.title">{{ __('portal.title') }}</th>
                        @if ($directory->photoSection())
                            <th scope="col" data-i18n="portal.status">{{ __('portal.status') }}</th>
                        @endif
                        <th scope="col" data-i18n="portal.actions">{{ __('portal.actions') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($records as $record)
                            @php
                                $column = $directory->nameField();
                                $status = ($record->is_active ?? null) ? 'active' : 'inactive';
                            @endphp
                            <tr>
                                <th scope="row">{{ $record->code }}</th>
                                <td><x-localized-copy :bn="$record->{$column.'_bn'}" :en="$record->{$column.'_en'}" /></td>
                                @if ($directory->photoSection())
                                    <td data-i18n="catalogue.{{ $status }}">{{ __('catalogue.'.$status) }}</td>
                                @endif
                                <td><a class="text-link" href="{{ route('catalogue.directory.edit', [$directory, $record->id]) }}" data-i18n="portal.edit">{{ __('portal.edit') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $records->links('portal.pagination') }}
        @else
            <p data-i18n="portal.empty">{{ __('portal.empty') }}</p>
        @endif
    </section>
@endsection

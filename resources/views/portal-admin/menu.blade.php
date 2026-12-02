@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <h1 class="admin-title" data-i18n="portal.admin_menu">{{ __('portal.admin_menu') }}</h1>
        <form class="form-grid" method="post" action="{{ route('portal-admin.menu.store') }}">
            @csrf
            @include('portal-admin.menu-fields', ['item' => new App\Models\PortalMenuItem])
        </form>
    </section>
    @foreach ($items as $parent)
        <section class="panel portal-stack">
            @foreach (collect([$parent])->concat($parent->children) as $item)
                <details class="item-card">
                    <summary><x-localized-copy :bn="$item->label_bn" :en="$item->label_en" /></summary>
                    <form class="form-grid" method="post" action="{{ route('portal-admin.menu.update', $item) }}">
                        @csrf
                        @method('PUT')
                        @include('portal-admin.menu-fields')
                    </form>
                </details>
            @endforeach
        </section>
    @endforeach
@endsection

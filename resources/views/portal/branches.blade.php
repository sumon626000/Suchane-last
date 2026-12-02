@extends('layouts.portal', ['titleBn' => __('portal.branches', [], 'bn'), 'titleEn' => __('portal.branches', [], 'en')])

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="portal.branches">{{ __('portal.branches') }}</h1>
        @if ($branches->isNotEmpty())
            <div class="catalog-grid branch-grid">
                @foreach ($branches as $branch)
                    <x-branch-card :branch="$branch" :asset="$photos->get($branch->code)?->assets->first()" />
                @endforeach
            </div>
            {{ $branches->links('portal.pagination') }}
        @else
            <p data-i18n="portal.no_branches">{{ __('portal.no_branches') }}</p>
        @endif
    </section>
@endsection

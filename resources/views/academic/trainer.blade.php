@extends('layouts.portal', ['titleBn' => __('academic.trainer', [], 'bn'), 'titleEn' => __('academic.trainer', [], 'en')])

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="academic.trainer">{{ __('academic.trainer') }}</h1>
        <a class="text-link" href="{{ route('account.profile') }}" data-i18n="accounts.profile">{{ __('accounts.profile') }}</a>
        <div class="catalog-grid">
            @forelse ($batches as $batch)
                <article class="item-card">
                    <h2><x-localized-copy :bn="$batch->title_bn" :en="$batch->title_en" /></h2>
                    <p><x-localized-copy :bn="$batch->course_bn" :en="$batch->course_en" /> · <x-localized-copy :bn="$batch->branch_bn" :en="$batch->branch_en" /></p>
                    <a class="portal-action" href="{{ route('attendance.index', $batch->id) }}" data-i18n="academic.attendance">{{ __('academic.attendance') }}</a>
                </article>
            @empty
                <p data-i18n="academic.none_batches">{{ __('academic.none_batches') }}</p>
            @endforelse
        </div>
    </section>
@endsection

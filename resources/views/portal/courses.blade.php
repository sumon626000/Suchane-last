@extends('layouts.portal', ['titleBn' => __('portal.courses', [], 'bn'), 'titleEn' => __('portal.courses', [], 'en')])

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="portal.courses">{{ __('portal.courses') }}</h1>
        @if ($courses->isNotEmpty())
            <div class="catalog-grid">
                @foreach ($courses as $course)
                    <article class="item-card">
                        @if ($asset = $photos->get($course->code)?->assets->first())
                            <x-portal-asset :asset="$asset" />
                        @endif
                        <h2><a href="{{ route('courses.show', $course->code) }}"><x-localized-copy :bn="$course->title_bn" :en="$course->title_en" /></a></h2>
                        <p><x-localized-copy :bn="$course->summary_bn" :en="$course->summary_en" /></p>
                        <p class="metadata"><x-localized-copy :bn="$course->duration_bn" :en="$course->duration_en" /></p>
                    </article>
                @endforeach
            </div>
            {{ $courses->links('portal.pagination') }}
        @else
            <p data-i18n="portal.no_courses">{{ __('portal.no_courses') }}</p>
        @endif
    </section>
@endsection

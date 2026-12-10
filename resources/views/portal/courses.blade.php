@extends('layouts.portal', ['titleBn' => __('portal.courses', [], 'bn'), 'titleEn' => __('portal.courses', [], 'en')])

@section('content')
    <section class="panel portal-stack">
        <h1 class="panel-heading" data-i18n="portal.courses">{{ __('portal.courses') }}</h1>
        @if ($courses->isNotEmpty())
            <div class="homepage-course-grid">
                @foreach ($courses as $course)
                    <article class="homepage-course-tile">
                        <a href="{{ route('courses.show', $course->code) }}" aria-label="{{ $course->title_bn }}">
                        @if ($asset = $photos->get($course->code)?->assets->first())
                            <img src="{{ route('portal.media', $asset) }}" alt="{{ $course->title_bn }}" loading="lazy" decoding="async">
                        @else
                            <img src="{{ asset('images/logo-suchana.jpg') }}" alt="{{ $course->title_bn }}" loading="lazy">
                        @endif
                        <h2 class="homepage-course-name"><x-localized-copy :bn="$course->title_bn" :en="$course->title_en" /></h2>
                        </a>
                    </article>
                @endforeach
            </div>
            {{ $courses->links('portal.pagination') }}
        @else
            <p data-i18n="portal.no_courses">{{ __('portal.no_courses') }}</p>
        @endif
    </section>
@endsection

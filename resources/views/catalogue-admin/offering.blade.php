@extends('portal-admin.layout')

@section('content')
    <section class="panel portal-stack">
        <a class="text-link" href="{{ route('catalogue.sessions.show', $admissionSession->id) }}"><x-localized-copy :bn="$admissionSession->title_bn" :en="$admissionSession->title_en" /></a>
        <h1 class="admin-title"><x-localized-copy :bn="$course->title_bn" :en="$course->title_en" /></h1>
        <p><x-localized-copy :bn="$branch->name_bn" :en="$branch->name_en" /></p>
        <div class="form-message">
            <strong data-i18n="catalogue.reserved">{{ __('catalogue.reserved') }}</strong> {{ $offer->reserved_seats }}
            <strong data-i18n="catalogue.available">{{ __('catalogue.available') }}</strong> {{ max(0, $offer->capacity - $offer->reserved_seats) }}
        </div>
        <details class="item-card" @if ($errors->any() && ! old('editing_batch')) open @endif>
            <summary data-i18n="catalogue.edit_offer">{{ __('catalogue.edit_offer') }}</summary>
            <form class="form-grid" method="post" action="{{ route('catalogue.offerings.update', [$admissionSession->id, $offer->id]) }}">
                @csrf
                @method('PUT')
                @include('catalogue-admin.money-fields')
                <button class="portal-action" type="submit" data-i18n="portal.save">{{ __('portal.save') }}</button>
            </form>
        </details>
    </section>
    <section class="panel portal-stack">
        <h2 class="panel-heading" data-i18n="catalogue.batches">{{ __('catalogue.batches') }}</h2>
        @foreach ($batches as $batch)
            <details class="item-card" @if ((string) old('editing_batch') === (string) $batch->id) open @endif>
                <summary><x-localized-copy :bn="$batch->title_bn" :en="$batch->title_en" /> · {{ $batch->capacity }}</summary>
                @if ($trainerNames->has($batch->trainer_id))
                    <p>{{ $trainerNames[$batch->trainer_id] }}</p>
                @endif
                <form class="form-grid" method="post" action="{{ route('catalogue.batches.update', [$admissionSession->id, $offer->id, $batch->id]) }}">
                    @csrf
                    @method('PUT')
                    @include('catalogue-admin.batch-fields')
                </form>
            </details>
        @endforeach
        <details class="item-card" @if ($batches->isEmpty() || old('editing_batch') === 'new') open @endif>
            <summary data-i18n="catalogue.new_batch">{{ __('catalogue.new_batch') }}</summary>
            <form class="form-grid" method="post" action="{{ route('catalogue.batches.store', [$admissionSession->id, $offer->id]) }}">
                @csrf
                @include('catalogue-admin.batch-fields', ['batch' => null])
            </form>
        </details>
    </section>
@endsection

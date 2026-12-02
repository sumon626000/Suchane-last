@if ($paginator->hasPages())
    <nav class="portal-pagination" aria-label="{{ __('portal.pagination_navigation') }}" data-i18n-aria-label="portal.pagination_navigation">
        @if ($paginator->previousPageUrl())
            <a class="portal-action" href="{{ $paginator->previousPageUrl() }}" rel="prev" data-i18n="portal.pagination_previous">{{ __('portal.pagination_previous') }}</a>
        @endif
        <span>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())
            <a class="portal-action" href="{{ $paginator->nextPageUrl() }}" rel="next" data-i18n="portal.pagination_next">{{ __('portal.pagination_next') }}</a>
        @endif
    </nav>
@endif

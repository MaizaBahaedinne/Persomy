@if ($paginator->hasPages())
    <nav class="pager" aria-label="{{ __('crm.pagination') }}">
        @if ($paginator->onFirstPage())<span>‹</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹</a>@endif
        <span>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">›</a>@else<span>›</span>@endif
    </nav>
@endif

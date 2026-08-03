@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="Навигация по страницам">
        @if ($paginator->onFirstPage())
            <span class="pagination-link is-disabled">&laquo; Назад</span>
        @else
            <a class="pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">&laquo; Назад</a>
        @endif

        <span class="pagination-status">
            Страница {{ $paginator->currentPage() }} из {{ $paginator->lastPage() }}
            <span class="muted">({{ $paginator->total() }} записей)</span>
        </span>

        @if ($paginator->hasMorePages())
            <a class="pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Вперёд &raquo;</a>
        @else
            <span class="pagination-link is-disabled">Вперёд &raquo;</span>
        @endif
    </nav>
@endif

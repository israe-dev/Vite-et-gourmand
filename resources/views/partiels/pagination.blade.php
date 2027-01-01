@if ($paginator->hasPages())
    <nav class="pagination-equipe" aria-label="Pages de la liste">
        @if ($paginator->previousPageUrl())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Page précédente</a>
        @endif
        <span>Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Page suivante</a>
        @endif
    </nav>
@endif

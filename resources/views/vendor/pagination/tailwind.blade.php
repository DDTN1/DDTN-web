@if ($paginator->hasPages())
    <nav class="pages" aria-label="Sider">
        @if (! $paginator->onFirstPage())<a href="{{ $paginator->previousPageUrl() }}" rel="prev">Forrige</a>@endif
        <span>Side {{ $paginator->currentPage() }} av {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Neste</a>@endif
    </nav>
@endif

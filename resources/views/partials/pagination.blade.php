@if ($paginator->hasPages())
    <nav class="pager" aria-label="Seiten">
        @if ($paginator->onFirstPage())<span></span>@else<a class="btn btn--small btn--line" href="{{ $paginator->previousPageUrl() }}" rel="prev">Zurück</a>@endif
        <span>Seite {{ $paginator->currentPage() }} von {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())<a class="btn btn--small btn--line" href="{{ $paginator->nextPageUrl() }}" rel="next">Weiter</a>@else<span></span>@endif
    </nav>
@endif

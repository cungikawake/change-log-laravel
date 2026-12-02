@if ($paginator->hasPages())
<nav class="cl-pagination" aria-label="Navigasi halaman">
    <span class="cl-muted">
        Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
    </span>
    <span class="cl-pages">
        @if ($paginator->onFirstPage())
            <span class="cl-page is-disabled">&lsaquo;</span>
        @else
            <a class="cl-page" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo;</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="cl-page is-disabled">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="cl-page is-active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="cl-page" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="cl-page" href="{{ $paginator->nextPageUrl() }}" rel="next">&rsaquo;</a>
        @else
            <span class="cl-page is-disabled">&rsaquo;</span>
        @endif
    </span>
</nav>
@endif

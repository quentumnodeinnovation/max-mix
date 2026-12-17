@if ($paginator->hasPages())
    <div class="pagination-bar">
        <div>
            Showing <strong>{{ $paginator->firstItem() }}</strong> to <strong>{{ $paginator->lastItem() }}</strong>
            of <strong>{{ $paginator->total() }}</strong> entries
        </div>
        <div class="pagination-links">
            @if ($paginator->onFirstPage())
                <span class="page-btn disabled">Prev</span>
            @else
                <a class="page-btn" href="{{ $paginator->previousPageUrl() }}">Prev</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="page-btn disabled">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="page-btn active">{{ $page }}</span>
                        @else
                            <a class="page-btn" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="page-btn" href="{{ $paginator->nextPageUrl() }}">Next</a>
            @else
                <span class="page-btn disabled">Next</span>
            @endif
        </div>
    </div>
@endif

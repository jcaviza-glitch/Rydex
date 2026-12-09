@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-3">
        <p class="num text-sm text-muted">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </p>

        <div class="flex items-center gap-1">
            @php($base = 'num inline-flex h-9 min-w-9 items-center justify-center rounded-md px-2.5 text-sm transition-colors duration-150')

            @if ($paginator->onFirstPage())
                <span class="{{ $base }} text-muted/40" aria-disabled="true">
                    @svg('heroicon-m-chevron-left', 'size-4')<span class="sr-only">Previous page</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $base }} text-muted hover:bg-surface-2 hover:text-text">
                    @svg('heroicon-m-chevron-left', 'size-4')<span class="sr-only">Previous page</span>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="{{ $base }} hidden text-muted sm:inline-flex">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="{{ $base }} bg-maroon font-semibold text-text">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="{{ $base }} hidden text-muted hover:bg-surface-2 hover:text-text sm:inline-flex" aria-label="Page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $base }} text-muted hover:bg-surface-2 hover:text-text">
                    @svg('heroicon-m-chevron-right', 'size-4')<span class="sr-only">Next page</span>
                </a>
            @else
                <span class="{{ $base }} text-muted/40" aria-disabled="true">
                    @svg('heroicon-m-chevron-right', 'size-4')<span class="sr-only">Next page</span>
                </span>
            @endif
        </div>
    </nav>
@endif

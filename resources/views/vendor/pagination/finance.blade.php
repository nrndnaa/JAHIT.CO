@if ($paginator->hasPages())
<nav class="pager" role="navigation" aria-label="Pagination">
    <p class="pager-info">
        Menunjukkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} daripada {{ $paginator->total() }} rekod
    </p>

    <ul class="pager-list">
        {{-- previous --}}
        @if ($paginator->onFirstPage())
            <li class="disabled" aria-disabled="true"><span>‹</span></li>
        @else
            <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya">‹</a></li>
        @endif

        {{-- page numbers --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <li class="disabled"><span>{{ $element }}</span></li>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <li class="active" aria-current="page"><span>{{ $page }}</span></li>
                    @else
                        <li><a href="{{ $url }}">{{ $page }}</a></li>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- next --}}
        @if ($paginator->hasMorePages())
            <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Seterusnya">›</a></li>
        @else
            <li class="disabled" aria-disabled="true"><span>›</span></li>
        @endif
    </ul>
</nav>
@endif

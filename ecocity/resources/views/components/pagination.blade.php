@if($paginator->hasPages())
    <nav class="pagination-wrap" aria-label="Постраничная навигация">
        <div class="form-hint">
            Показано {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} из {{ $paginator->total() }}
        </div>
        <div class="pagination-links">
            @if($paginator->onFirstPage())
                <span class="page-link disabled" aria-disabled="true">← Назад</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="page-link" rel="prev">← Назад</a>
            @endif

            @foreach($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if($page == $paginator->currentPage())
                    <span class="page-link active" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="page-link">{{ $page }}</a>
                @endif
            @endforeach

            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="page-link" rel="next">Вперёд →</a>
            @else
                <span class="page-link disabled" aria-disabled="true">Вперёд →</span>
            @endif
        </div>
    </nav>
@endif

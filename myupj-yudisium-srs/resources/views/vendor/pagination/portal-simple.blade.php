@if ($paginator->hasPages())
    <nav class="portal-pagination portal-pagination-simple" role="navigation" aria-label="Navigasi halaman">
        <div class="portal-pagination-summary">
            @if ($paginator->count() > 0)
                Menampilkan {{ $paginator->count() }} data pada halaman ini
            @endif
        </div>
        <div class="portal-pagination-controls">
            @if ($paginator->onFirstPage())
                <span class="portal-pagination-link is-disabled" aria-disabled="true">‹ Sebelumnya</span>
            @else
                <a class="portal-pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Sebelumnya</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="portal-pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Selanjutnya ›</a>
            @else
                <span class="portal-pagination-link is-disabled" aria-disabled="true">Selanjutnya ›</span>
            @endif
        </div>
    </nav>
@endif

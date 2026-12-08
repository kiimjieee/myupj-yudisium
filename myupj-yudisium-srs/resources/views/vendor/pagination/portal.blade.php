@if ($paginator->hasPages())
    <nav class="portal-pagination" role="navigation" aria-label="Navigasi halaman">
        <div class="portal-pagination-summary">
            @if ($paginator->total() > 0)
                Menampilkan <strong>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong>
                dari <strong>{{ $paginator->total() }}</strong> data
            @else
                Tidak ada data
            @endif
        </div>

        <div class="portal-pagination-controls">
            @if ($paginator->onFirstPage())
                <span class="portal-pagination-link is-disabled" aria-disabled="true">‹ Sebelumnya</span>
            @else
                <a class="portal-pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Sebelumnya</a>
            @endif

            <div class="portal-pagination-pages" aria-label="Nomor halaman">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="portal-pagination-ellipsis" aria-hidden="true">…</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="portal-pagination-link is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="portal-pagination-link" href="{{ $url }}" aria-label="Ke halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a class="portal-pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Selanjutnya ›</a>
            @else
                <span class="portal-pagination-link is-disabled" aria-disabled="true">Selanjutnya ›</span>
            @endif
        </div>
    </nav>
@endif

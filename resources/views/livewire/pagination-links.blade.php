<div>
    @if ($paginator->hasPages())
        <div class="pagination-container">
            <div class="pagination-info tabular-nums">
                Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
            </div>

            <div class="pagination-links">
                @if ($paginator->onFirstPage())
                    <span class="pagination-link disabled">Sebelumnya</span>
                @else
                    <button type="button" wire:click="previousPage" wire:loading.attr="disabled" rel="prev" class="pagination-link">Sebelumnya</button>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="pagination-link disabled">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="pagination-link active" wire:key="paginator-page-{{ $page }}">{{ $page }}</span>
                            @else
                                <button type="button" wire:click="gotoPage({{ $page }})" class="pagination-link" wire:key="paginator-page-{{ $page }}">{{ $page }}</button>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage" wire:loading.attr="disabled" rel="next" class="pagination-link">Berikutnya</button>
                @else
                    <span class="pagination-link disabled">Berikutnya</span>
                @endif
            </div>
        </div>
    @endif
</div>

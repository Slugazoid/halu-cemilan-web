@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman pesanan" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-zinc-500" aria-live="polite">
            <span class="font-medium text-zinc-700">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari {{ $paginator->total() }} pesanan
        </p>

        <div class="flex items-center gap-1">
            <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')"
                wire:loading.attr="disabled" @disabled($paginator->onFirstPage()) aria-label="Halaman sebelumnya"
                class="grid size-11 cursor-pointer place-items-center rounded-lg border border-zinc-200 bg-white text-zinc-600 transition-colors hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600 disabled:cursor-default disabled:border-transparent disabled:text-zinc-300 disabled:hover:bg-white">
                <span aria-hidden="true" class="text-xl">‹</span>
            </button>

            <div class="hidden items-center gap-1 sm:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="grid size-11 place-items-center text-zinc-400">{{ $element }}</span>
                    @else
                        @foreach ($element as $page => $url)
                            @if ($page === $paginator->currentPage())
                                <span wire:key="order-page-{{ $page }}" aria-current="page" aria-label="Halaman {{ $page }}"
                                    class="grid size-11 place-items-center rounded-lg border border-sky-200 bg-sky-50 text-sm font-semibold text-sky-800">{{ $page }}</span>
                            @else
                                <button type="button" wire:key="order-page-{{ $page }}"
                                    wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" wire:loading.attr="disabled"
                                    aria-label="Ke halaman {{ $page }}"
                                    class="grid size-11 cursor-pointer place-items-center rounded-lg border border-transparent bg-white text-sm text-zinc-600 transition-colors hover:border-zinc-200 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600 disabled:opacity-50">{{ $page }}</button>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            <span class="px-2 text-xs text-zinc-600 sm:hidden">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

            <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')"
                wire:loading.attr="disabled" @disabled(! $paginator->hasMorePages()) aria-label="Halaman berikutnya"
                class="grid size-11 cursor-pointer place-items-center rounded-lg border border-zinc-200 bg-white text-zinc-600 transition-colors hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600 disabled:cursor-default disabled:border-transparent disabled:text-zinc-300 disabled:hover:bg-white">
                <span aria-hidden="true" class="text-xl">›</span>
            </button>
        </div>
    </nav>
@endif

@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman diskon" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-zinc-500" aria-live="polite">
            <span class="font-medium text-zinc-700">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari {{ $paginator->total() }} diskon
        </p>

        <div class="flex flex-wrap items-center gap-1">
            <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')"
                wire:loading.attr="disabled" @disabled($paginator->onFirstPage()) aria-label="Halaman sebelumnya"
                class="grid size-11 cursor-pointer place-items-center rounded-lg border border-zinc-200 bg-white text-zinc-600 transition-colors hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600 disabled:cursor-default disabled:border-transparent disabled:text-zinc-300 disabled:hover:bg-white">
                <span aria-hidden="true" class="text-xl">‹</span>
            </button>

            <div class="hidden items-center gap-1 sm:flex">
                @php
                    $firstPage = max(1, min($paginator->currentPage() - 1, $paginator->lastPage() - 2));
                    $lastPage = min($paginator->lastPage(), $firstPage + 2);
                @endphp
                @for ($page = $firstPage; $page <= $lastPage; $page++)
                            @if ($page === $paginator->currentPage())
                                <span wire:key="discount-page-{{ $page }}" aria-current="page" aria-label="Halaman {{ $page }}"
                                    class="grid size-11 place-items-center rounded-lg border border-sky-200 bg-sky-50 text-sm font-semibold text-sky-800">{{ $page }}</span>
                            @else
                                <button type="button" wire:key="discount-page-{{ $page }}"
                                    wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" wire:loading.attr="disabled"
                                    aria-label="Ke halaman {{ $page }}"
                                    class="grid size-11 cursor-pointer place-items-center rounded-lg border border-transparent bg-white text-sm text-zinc-600 transition-colors hover:border-zinc-200 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600 disabled:opacity-50">{{ $page }}</button>
                            @endif
                @endfor
            </div>

            <span class="px-2 text-xs text-zinc-600 sm:hidden">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

            <div class="relative order-last ml-2" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.stop="open = false; $refs.jumpButton.focus()" x-on:discount-page-jumped.window="open = false; $refs.jumpButton.focus()">
                <button type="button" x-ref="jumpButton" x-on:click="open = !open; if (open) $nextTick(() => $refs.jumpInput.focus())" x-bind:aria-expanded="open" aria-controls="discount-page-jump" class="admin-button admin-button-outline whitespace-nowrap">Ke halaman</button>
                <form id="discount-page-jump" x-show="open" x-cloak wire:submit="jumpToPage" class="absolute bottom-full right-0 z-20 mb-2 grid w-56 gap-3 rounded-xl border border-zinc-200 bg-white p-4 shadow-lg">
                    <label for="discountJumpPage" class="text-sm font-medium text-zinc-900">Ke halaman (1–{{ $paginator->lastPage() }})</label>
                    <div class="flex gap-2">
                        <input id="discountJumpPage" x-ref="jumpInput" wire:model="jumpPage" type="number" inputmode="numeric" min="1" max="{{ $paginator->lastPage() }}" step="1" required class="admin-input min-w-0 flex-1" placeholder="Nomor">
                        <button type="submit" wire:loading.attr="disabled" class="admin-button admin-button-primary">Buka</button>
                    </div>
                    @error('jumpPage') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                </form>
            </div>

            <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')"
                wire:loading.attr="disabled" @disabled(! $paginator->hasMorePages()) aria-label="Halaman berikutnya"
                class="grid size-11 cursor-pointer place-items-center rounded-lg border border-zinc-200 bg-white text-zinc-600 transition-colors hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600 disabled:cursor-default disabled:border-transparent disabled:text-zinc-300 disabled:hover:bg-white">
                <span aria-hidden="true" class="text-xl">›</span>
            </button>
        </div>
    </nav>
@endif

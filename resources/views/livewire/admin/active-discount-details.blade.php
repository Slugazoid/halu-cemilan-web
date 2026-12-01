<dialog x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.closeActiveDetails()" aria-labelledby="active-discounts-title" class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-5xl overflow-y-auto rounded-xl border border-border bg-white p-5 text-foreground shadow-xl backdrop:bg-black/40 sm:p-6">
    <div class="grid gap-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 id="active-discounts-title" class="text-xl font-semibold">Seluruh diskon aktif</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ $activeDetails->count() }} diskon sedang berlaku. Jika bertumpuk, sistem memakai potongan terbesar.</p>
            </div>
            <button type="button" autofocus wire:click="closeActiveDetails" class="admin-button admin-button-outline">Tutup</button>
        </div>
        @forelse ($activeDetails as $entry)
            @php($activeDiscount = $entry['discount'])
            <section class="grid gap-3 border-t border-border pt-5" aria-label="Rincian diskon {{ $activeDiscount->name }}">
                <div>
                    <h3 class="font-semibold">{{ $activeDiscount->name }} · {{ $activeDiscount->type === \App\Enums\DiscountType::Percent ? $activeDiscount->value.'%' : \App\Support\Rupiah::format($activeDiscount->value) }}</h3>
                    <p class="mt-1 text-xs text-zinc-500">{{ $activeDiscount->categories->isNotEmpty() ? 'Kategori '.$activeDiscount->categories->pluck('name')->implode(', ') : 'Menu pilihan' }} · {{ $entry['prices']->count() }} menu</p>
                    <p class="mt-1 text-xs text-zinc-500">{{ $activeDiscount->starts_at->timezone(config('app.timezone'))->format('d M Y, H:i') }} — {{ $activeDiscount->ends_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Tanpa batas akhir' }} ({{ config('app.timezone') }})</p>
                </div>
                @include('livewire.admin.discount-price-table', ['detailPrices' => $entry['prices']])
            </section>
        @empty
            <p class="py-8 text-center text-sm text-zinc-500">Belum ada diskon yang sedang aktif.</p>
        @endforelse
        <p class="text-xs text-zinc-500">Harga setelah pembulatan, tanpa tambahan varian.</p>
    </div>
</dialog>

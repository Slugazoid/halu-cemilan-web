<dialog x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.closeDetail()" aria-labelledby="discount-detail-title" class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-3xl overflow-y-auto rounded-xl border border-border bg-white p-5 text-foreground shadow-xl backdrop:bg-black/40 sm:p-6">
    <div class="grid gap-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs text-zinc-500">Detail diskon</p>
                <h2 id="discount-detail-title" class="mt-1 text-xl font-semibold">{{ $detailDiscount->name }}</h2>
            </div>
            <button type="button" autofocus wire:click="closeDetail" class="admin-button admin-button-outline">Tutup</button>
        </div>
        <dl class="grid gap-4 rounded-lg bg-zinc-50 p-4 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-zinc-500">Besar diskon</dt><dd class="mt-1 font-medium">{{ $detailDiscount->type === \App\Enums\DiscountType::Percent ? $detailDiscount->value.'%' : \App\Support\Rupiah::format($detailDiscount->value) }}</dd></div>
            <div><dt class="text-xs text-zinc-500">Status</dt><dd class="mt-1 font-medium">{{ $detailDiscount->status()->label() }}</dd></div>
            <div><dt class="text-xs text-zinc-500">Mulai ({{ config('app.timezone') }})</dt><dd class="mt-1">{{ $detailDiscount->starts_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</dd></div>
            <div><dt class="text-xs text-zinc-500">Selesai</dt><dd class="mt-1">{{ $detailDiscount->ends_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Tanpa batas akhir' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs text-zinc-500">Berlaku untuk</dt><dd class="mt-1">{{ $detailDiscount->categories->isNotEmpty() ? 'Kategori '.$detailDiscount->categories->pluck('name')->implode(', ') : 'Menu pilihan' }} · {{ $detailPrices->count() }} menu</dd></div>
        </dl>
        <div class="grid gap-2">
            <h3 class="font-semibold">Rincian harga menu</h3>
            <p class="text-xs leading-relaxed text-zinc-500">Bandingkan hasil diskon ini dengan harga yang berlaku sekarang. Sistem memakai satu diskon aktif dengan potongan terbesar, tanpa tambahan varian.</p>
            @include('livewire.admin.discount-price-table', ['detailPrices' => $detailPrices])
        </div>
    </div>
</dialog>

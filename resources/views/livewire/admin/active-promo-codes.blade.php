<dialog x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.closeActiveCodes()" aria-labelledby="active-promo-title" class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-5xl overflow-y-auto rounded-xl border border-border bg-white p-5 text-foreground shadow-xl backdrop:bg-black/40 sm:p-6">
    <div class="grid gap-5">
        <div class="flex items-start justify-between gap-3">
            <div><h2 id="active-promo-title" class="text-xl font-semibold">Seluruh kode promo aktif</h2><p class="mt-1 text-sm text-zinc-500">{{ $activeCodes->count() }} kode sedang dalam periode aktif. Pemakaian tetap mengikuti syarat dan sisa kuota.</p></div>
            <button type="button" autofocus wire:click="closeActiveCodes" class="admin-button admin-button-outline">Tutup</button>
        </div>
        @forelse ($activeCodes as $activeCode)
            <section class="grid gap-3 border-t border-border pt-5" aria-label="Kode aktif {{ $activeCode->code }}">
                <h3 class="font-semibold">{{ $activeCode->code }} · {{ $activeCode->type === \App\Enums\DiscountType::Percent ? $activeCode->value.'%' : \App\Support\Rupiah::format($activeCode->value) }}</h3>
                <dl class="grid gap-4 rounded-lg bg-zinc-50 p-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div><dt class="text-xs text-zinc-500">Maksimal potongan</dt><dd class="mt-1">{{ $activeCode->max_discount !== null ? \App\Support\Rupiah::format($activeCode->max_discount) : 'Sesuai nominal' }}</dd></div>
                    <div><dt class="text-xs text-zinc-500">Minimal belanja</dt><dd class="mt-1">{{ \App\Support\Rupiah::format($activeCode->min_spend ?? 0) }}</dd></div>
                    <div><dt class="text-xs text-zinc-500">Pemakaian / kuota</dt><dd class="mt-1">{{ $activeCode->used_count }} / {{ $activeCode->quota ?? 'Tanpa batas' }}@if ($activeCode->quota !== null && $activeCode->used_count >= $activeCode->quota)<span class="ml-2 rounded-md bg-amber-50 px-2 py-1 text-xs text-amber-800">Kuota habis</span>@endif</dd></div>
                    <div><dt class="text-xs text-zinc-500">Batas per nomor WA</dt><dd class="mt-1">{{ $activeCode->per_customer_limit }} kali</dd></div>
                    <div><dt class="text-xs text-zinc-500">Khusus pelanggan baru</dt><dd class="mt-1">{{ $activeCode->new_customers_only ? 'Ya' : 'Tidak' }}</dd></div>
                    <div><dt class="text-xs text-zinc-500">Zona waktu</dt><dd class="mt-1">{{ config('app.timezone') }}</dd></div>
                    <div><dt class="text-xs text-zinc-500">Mulai</dt><dd class="mt-1">{{ $activeCode->starts_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</dd></div>
                    <div><dt class="text-xs text-zinc-500">Selesai</dt><dd class="mt-1">{{ $activeCode->ends_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Tanpa batas akhir' }}</dd></div>
                </dl>
            </section>
        @empty
            <p class="py-8 text-center text-sm text-zinc-500">Belum ada kode promo yang sedang aktif.</p>
        @endforelse
    </div>
</dialog>

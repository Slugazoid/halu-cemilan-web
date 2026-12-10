<div class="grid min-w-0 gap-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h1 class="text-2xl font-semibold tracking-tight">Kode promo</h1><p class="mt-1 text-sm text-muted-foreground">Kode potongan yang dimasukkan pelanggan saat checkout.</p></div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="showActiveCodes" class="admin-button admin-button-outline">Lihat semua Kode Promo Aktif</button>
            <a href="{{ route('admin.promo-codes.create') }}" class="admin-button admin-button-primary">Tambah kode promo</a>
        </div>
    </div>
    @if (session('status')) <x-admin.toast :message="session('status')" /> @endif
    @if ($showAllActive)
        @include('livewire.admin.active-promo-codes')
    @endif
    @if ($detail)
        <dialog x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.closeDetail()" aria-labelledby="promo-detail-title" class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-xl border border-border bg-white p-6 shadow-xl backdrop:bg-black/40">
            <div class="flex justify-between gap-3"><h2 id="promo-detail-title" class="text-xl font-semibold">{{ $detail->code }}</h2><button type="button" autofocus wire:click="closeDetail" class="admin-button admin-button-outline">Tutup</button></div>
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-zinc-500">Potongan</dt><dd>{{ $detail->type === \App\Enums\DiscountType::Percent ? $detail->value.'%' : \App\Support\Rupiah::format($detail->value) }}</dd></div>
                <div><dt class="text-zinc-500">Maksimal potongan</dt><dd>{{ $detail->max_discount !== null ? \App\Support\Rupiah::format($detail->max_discount) : 'Sesuai nominal' }}</dd></div>
                <div><dt class="text-zinc-500">Status</dt><dd>{{ $detail->status()->label() }}</dd></div>
                <div><dt class="text-zinc-500">Pemakaian / kuota</dt><dd>{{ $detail->used_count }} / {{ $detail->quota ?? 'Tanpa batas' }}</dd></div>
                <div><dt class="text-zinc-500">Minimal belanja</dt><dd>{{ \App\Support\Rupiah::format($detail->min_spend ?? 0) }}</dd></div>
                <div><dt class="text-zinc-500">Batas per nomor WA</dt><dd>{{ $detail->per_customer_limit }} kali</dd></div>
                <div><dt class="text-zinc-500">Khusus pelanggan baru</dt><dd>{{ $detail->new_customers_only ? 'Ya' : 'Tidak' }}</dd></div>
                <div><dt class="text-zinc-500">Zona waktu</dt><dd>{{ config('app.timezone') }}</dd></div>
                <div><dt class="text-zinc-500">Mulai</dt><dd>{{ $detail->starts_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</dd></div>
                <div><dt class="text-zinc-500">Selesai</dt><dd>{{ $detail->ends_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Tanpa batas akhir' }}</dd></div>
            </dl>
        </dialog>
    @endif
    @if (count($deletingIds) > 0)
        <dialog x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.cancelDelete()" aria-labelledby="promo-delete-title" class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-border bg-white p-6 shadow-xl backdrop:bg-black/40">
            <div class="grid gap-4"><h2 id="promo-delete-title" class="text-lg font-semibold">{{ $deleting ? 'Hapus kode '.$deleting->code.'?' : 'Hapus '.count($deletingIds).' kode promo terpilih?' }}</h2><p class="text-sm text-zinc-600">Kode yang sudah dihapus tidak bisa dikembalikan.</p>
                @error('deletePromo') <p role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
                <div class="flex justify-end gap-2"><button type="button" autofocus wire:click="cancelDelete" class="admin-button admin-button-outline">Batal</button><button type="button" wire:click="delete" wire:loading.attr="disabled" class="admin-button bg-red-700 text-white">Ya, hapus kode</button></div>
            </div>
        </dialog>
    @endif
    <section aria-label="Daftar kode promo" class="min-w-0 rounded-xl border border-border bg-white shadow-xs">
        <form wire:submit="applyFilters" class="flex flex-wrap gap-3 border-b border-border p-4 sm:p-5">
            <label for="promoSearch" class="sr-only">Cari kode promo</label><input id="promoSearch" wire:model.live.debounce.350ms="search" type="search" maxlength="80" placeholder="Cari kode promo…" class="admin-input min-w-0 flex-1 basis-56 border-zinc-200">
            <label for="promoStatus" class="sr-only">Filter status kode promo</label><select id="promoStatus" wire:model="statusFilter" wire:change="applyFilters" class="admin-input w-auto border-zinc-200"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach</select>
            <button class="admin-button admin-button-outline">Cari</button>
            <span wire:loading.delay wire:target="search,applyFilters" role="status" class="self-center text-xs text-zinc-500">Mencari…</span>
        </form>
        @error('search') <p role="alert" class="p-4 text-sm text-destructive">{{ $message }}</p> @enderror
        @error('statusFilter') <p role="alert" class="p-4 text-sm text-destructive">{{ $message }}</p> @enderror
        @error('selected') <p role="alert" class="p-4 text-sm text-destructive">Pilih kode promo yang ingin diubah.</p> @enderror
        @error('selected.*') <p role="alert" class="p-4 text-sm text-destructive">Pilihan kode sudah tidak tersedia. Muat ulang daftar.</p> @enderror
        @if (count($selected) > 0)
            <div class="flex flex-wrap items-center gap-2 border-b border-border bg-zinc-50 px-5 py-3" role="region" aria-label="Aksi kode promo terpilih">
                <div class="mr-auto"><p class="text-sm font-medium" role="status">{{ count($selected) }} kode promo dipilih</p><p class="text-xs text-zinc-500">Sakelar pada kode terpilih mengubah semua yang dicentang.</p></div>
                <button type="button" wire:click="confirmDeleteSelected" wire:loading.attr="disabled" class="admin-button admin-button-outline bg-white text-destructive">Hapus terpilih</button>
                <button type="button" wire:click="$set('selected', [])" class="admin-button">Batal pilih</button>
            </div>
        @endif
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel kode promo">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-border bg-zinc-50 text-xs text-zinc-500"><tr>
                    <th scope="col" class="w-12 pl-5 py-4"><input type="checkbox" aria-label="Pilih semua kode promo di halaman ini" wire:click="selectPage" x-data x-bind:checked="$wire.selected.length === {{ $promos->count() }} && {{ $promos->count() }} > 0" x-effect="$el.indeterminate = $wire.selected.length > 0 && $wire.selected.length < {{ $promos->count() }}" @disabled($promos->isEmpty()) class="size-4 cursor-pointer rounded border-zinc-300 accent-zinc-900"></th>
                    <th scope="col" class="px-5 py-4 font-medium">Kode</th>
                    @foreach (['Potongan', 'Periode', 'Pemakaian', 'Status'] as $heading)<th scope="col" class="px-4 py-4 font-medium">{{ $heading }}</th>@endforeach
                    <th scope="col" class="px-4 py-4 text-center font-medium">Diaktifkan</th>
                    <th scope="col" class="px-5 py-4 font-medium">Tindakan</th>
                </tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($promos as $promo)
                        @php
                            $status = $promo->status();
                            $badge = match ($status) {
                                \App\Enums\DiscountStatus::Active => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                \App\Enums\DiscountStatus::Scheduled => 'bg-sky-50 text-sky-800 ring-sky-200',
                                \App\Enums\DiscountStatus::Expired => 'bg-amber-50 text-amber-800 ring-amber-200',
                                \App\Enums\DiscountStatus::Inactive => 'bg-zinc-100 text-zinc-600 ring-zinc-200',
                            };
                        @endphp
                        <tr wire:key="promo-{{ $promo->id }}" class="hover:bg-zinc-50/60">
                            <td class="pl-5 py-4"><input type="checkbox" wire:model.live="selected" value="{{ $promo->id }}" aria-label="Pilih kode {{ $promo->code }}" class="size-4 cursor-pointer rounded border-zinc-300 accent-zinc-900"></td>
                            <td class="px-5 py-4 font-semibold">{{ $promo->code }}</td>
                            <td class="px-4 py-4"><p>{{ $promo->type === \App\Enums\DiscountType::Percent ? $promo->value.'%' : \App\Support\Rupiah::format($promo->value) }}</p>@if($promo->max_discount)<p class="mt-1 text-xs text-zinc-500">Maks. {{ \App\Support\Rupiah::format($promo->max_discount) }}</p>@endif</td>
                            <td class="whitespace-nowrap px-4 py-4 text-xs text-zinc-600"><p>{{ $promo->starts_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</p><p class="mt-1">{{ $promo->ends_at ? 's.d. '.$promo->ends_at->timezone(config('app.timezone'))->format('d M Y, H:i') : 'Tanpa batas akhir' }}</p></td>
                            <td class="px-4 py-4">{{ $promo->used_count }} / {{ $promo->quota ?? '∞' }}</td>
                            <td class="px-4 py-4"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $badge }}">{{ $status->label() }}</span></td>
                            <td class="px-4 py-4"><button type="button" role="switch" aria-checked="{{ $promo->is_active ? 'true' : 'false' }}" aria-label="Aktifkan kode {{ $promo->code }}" wire:click="toggleActive({{ $promo->id }})" wire:loading.attr="disabled" class="flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2"><span @class(['flex h-6 w-10 items-center rounded-full p-0.5 transition-colors', 'bg-emerald-600' => $promo->is_active, 'bg-zinc-300' => ! $promo->is_active])><span @class(['size-5 rounded-full bg-white shadow-sm transition-transform', 'translate-x-4' => $promo->is_active])></span></span></button></td>
                            <td class="px-5 py-4"><div class="flex justify-start gap-1"><button type="button" wire:click="showDetail({{ $promo->id }})" class="admin-button font-medium" aria-label="Detail kode {{ $promo->code }}">Detail</button><a href="{{ route('admin.promo-codes.edit', $promo) }}" class="admin-button font-medium" aria-label="Ubah kode {{ $promo->code }}">Ubah</a><button type="button" wire:click="confirmDelete({{ $promo->id }})" class="admin-button font-medium text-destructive" aria-label="Hapus kode {{ $promo->code }}">Hapus</button></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-14 text-center text-zinc-500">Belum ada kode promo yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center gap-4 border-t border-border px-5 py-4 text-xs text-zinc-500">
            <div class="flex items-center gap-2">
                <label for="pageSize">Per halaman</label><select id="pageSize" wire:model="pageSize" wire:change="applyPageSize" class="min-h-11 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 focus:outline-2 focus:outline-offset-2 focus:outline-zinc-300">@foreach ([10,20,50,100] as $size)<option value="{{ $size }}">{{ $size }}</option>@endforeach</select>
            </div>
            <div class="min-w-0 flex-1 basis-64">
                @if ($promos->hasPages())
                    {{ $promos->links('admin.promo-codes.pagination') }}
                @else
                    {{ $promos->total() }} kode promo
                @endif
            </div>
            @error('pageSize')<p role="alert" class="text-destructive">{{ $message }}</p>@enderror
        </div>
    </section>
</div>

<div class="grid min-w-0 gap-5">
    @if ($detailDiscount)
        @include('livewire.admin.discount-detail')
    @endif
    @if ($showAllActive)
        @include('livewire.admin.active-discount-details')
    @endif
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="grid gap-1">
            <h1 class="text-2xl font-semibold tracking-tight">Diskon menu</h1>
            <p class="text-sm text-muted-foreground">Atur potongan harga untuk menu atau kategori pilihan.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="showActiveDetails" class="admin-button admin-button-outline">Lihat semua diskon aktif</button>
            <a href="{{ route('admin.discounts.create') }}" class="admin-button admin-button-primary">Tambah diskon</a>
        </div>
    </div>

    @if (session('status'))
        <div wire:key="discount-toast-{{ hash('sha256', session('status').microtime(true)) }}" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 4500)" x-show="visible" x-transition.opacity.duration.150ms role="status" class="fixed right-4 top-4 z-50 flex w-[calc(100%-2rem)] max-w-sm items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 shadow-lg">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6" /></svg>
            <p class="flex-1 leading-relaxed">{{ session('status') }}</p>
            <button type="button" x-on:click="visible = false" aria-label="Tutup notifikasi" class="-m-2 flex size-9 shrink-0 items-center justify-center rounded-md hover:bg-emerald-100 focus-visible:outline-2">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
            </button>
        </div>
    @endif

    @if (count($deletingIds) > 0)
        <dialog x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.cancelDelete()" aria-labelledby="delete-discount-title" aria-describedby="delete-discount-description" class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-xl border border-border bg-white p-6 text-foreground shadow-xl backdrop:bg-black/40">
            <div class="grid gap-4">
            <h2 id="delete-discount-title" class="text-lg font-semibold">{{ $deletingDiscount ? 'Hapus diskon '.$deletingDiscount->name.'?' : 'Hapus '.count($deletingIds).' diskon terpilih?' }}</h2>
            <p id="delete-discount-description" class="text-sm leading-relaxed text-zinc-600">Diskon yang dihapus tidak bisa dikembalikan. Rincian pesanan lama tetap tersimpan.</p>
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" autofocus wire:click="cancelDelete" wire:loading.attr="disabled" class="admin-button admin-button-outline">Batal</button>
                <button type="button" wire:click="delete" wire:loading.attr="disabled" class="admin-button bg-red-700 text-white hover:bg-red-800">Ya, hapus diskon</button>
            </div>
            </div>
        </dialog>
    @endif

    <section class="min-w-0 rounded-xl border border-border bg-white shadow-xs" aria-label="Daftar diskon">
        <form wire:submit="applyFilters" class="flex flex-wrap gap-3 border-b border-border p-4 sm:p-5">
            <label for="discountSearch" class="sr-only">Cari nama diskon</label>
            <input id="discountSearch" type="search" wire:model.live.debounce.350ms="search" maxlength="80" placeholder="Cari nama diskon…" class="admin-input min-w-0 flex-1 basis-56 border-zinc-200">
            <label for="discountStatus" class="sr-only">Filter status diskon</label>
            <select id="discountStatus" wire:model="statusFilter" wire:change="applyFilters" class="admin-input w-auto border-zinc-200">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
            <button class="admin-button admin-button-outline">Cari</button>
            <span wire:loading.delay wire:target="search,applyFilters" role="status" class="self-center text-xs text-zinc-500">Mencari…</span>
        </form>
        @if (count($selectedDiscountIds) > 0)
            <div class="flex flex-wrap items-center gap-2 border-b border-border bg-zinc-50 px-5 py-3" role="region" aria-label="Aksi diskon terpilih">
                <div class="mr-auto">
                    <p class="text-sm font-medium" role="status">{{ count($selectedDiscountIds) }} diskon dipilih</p>
                    <p class="text-xs text-zinc-500">Sakelar pada diskon terpilih mengubah semua yang dicentang.</p>
                </div>
                <button type="button" wire:click="confirmDeleteSelected" wire:loading.attr="disabled" class="admin-button admin-button-outline bg-white text-destructive">Hapus terpilih</button>
                <button type="button" wire:click="$set('selectedDiscountIds', [])" class="admin-button">Batal pilih</button>
            </div>
        @endif
        @error('search') <p role="alert" class="px-5 pt-3 text-sm text-destructive">{{ $message }}</p> @enderror
        @error('statusFilter') <p role="alert" class="px-5 pt-3 text-sm text-destructive">{{ $message }}</p> @enderror
        @error('selectedDiscountIds') <p role="alert" class="px-5 pt-3 text-sm text-destructive">Pilih diskon yang ingin diubah.</p> @enderror
        @error('selectedDiscountIds.*') <p role="alert" class="px-5 pt-3 text-sm text-destructive">Pilihan diskon sudah tidak tersedia. Muat ulang daftar.</p> @enderror

        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel diskon, geser untuk melihat semua kolom">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-border bg-zinc-50 text-xs text-zinc-500">
                    <tr>
                        <th scope="col" class="w-12 pl-5 py-4">
                            <input type="checkbox" aria-label="Pilih semua diskon di halaman ini" wire:click="selectPage" x-bind:checked="$wire.selectedDiscountIds.length === {{ $discounts->count() }} && {{ $discounts->count() }} > 0" @disabled($discounts->isEmpty()) x-data x-effect="$el.indeterminate = $wire.selectedDiscountIds.length > 0 && $wire.selectedDiscountIds.length < {{ $discounts->count() }}" class="size-4 cursor-pointer rounded border-zinc-300 accent-zinc-900">
                        </th>
                        <th scope="col" class="w-40 min-w-40 px-5 py-4 font-medium">Diskon</th>
                        <th scope="col" class="px-4 py-4 font-medium">Berlaku untuk</th>
                        <th scope="col" class="px-4 py-4 font-medium">Periode</th>
                        <th scope="col" class="px-4 py-4 font-medium">Status</th>
                        <th scope="col" class="px-4 py-4 text-center font-medium">Diaktifkan</th>
                        <th scope="col" class="px-5 py-4 font-medium">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($discounts as $discount)
                        @php
                            $status = $discount->status();
                            $badge = match ($status) {
                                \App\Enums\DiscountStatus::Active => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                \App\Enums\DiscountStatus::Scheduled => 'bg-sky-50 text-sky-800 ring-sky-200',
                                \App\Enums\DiscountStatus::Expired => 'bg-amber-50 text-amber-800 ring-amber-200',
                                \App\Enums\DiscountStatus::Inactive => 'bg-zinc-100 text-zinc-600 ring-zinc-200',
                            };
                        @endphp
                        <tr wire:key="discount-{{ $discount->id }}" class="hover:bg-zinc-50/60">
                            <td class="pl-5 py-4"><input type="checkbox" wire:model.live="selectedDiscountIds" value="{{ $discount->id }}" aria-label="Pilih diskon {{ $discount->name }}" class="size-4 cursor-pointer rounded border-zinc-300 accent-zinc-900"></td>
                            <td class="w-40 min-w-40 px-5 py-4">
                                <p class="break-words font-semibold">{{ $discount->name }}</p>
                                <p class="mt-1 text-xs text-zinc-500">{{ $discount->type === \App\Enums\DiscountType::Percent ? $discount->value.'%' : \App\Support\Rupiah::format($discount->value) }}</p>
                            </td>
                            <td class="w-60 max-w-60 px-4 py-4">
                                <p class="text-xs text-zinc-500">{{ $discount->categories->isNotEmpty() ? $discount->categories->count().' kategori' : $discount->menuItems->count().' produk' }}</p>
                                <p class="mt-1 line-clamp-2 break-words">{{ $discount->categories->pluck('name')->merge($discount->menuItems->pluck('name'))->implode(', ') ?: 'Target sudah diarsipkan' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-xs text-zinc-600">
                                <p>{{ $discount->starts_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</p>
                                <p class="mt-1">{{ $discount->ends_at ? 's.d. '.$discount->ends_at->timezone(config('app.timezone'))->format('d M Y, H:i') : 'Tanpa batas akhir' }}</p>
                            </td>
                            <td class="px-4 py-4"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $badge }}">{{ $status->label() }}</span></td>
                            <td class="px-4 py-4">
                                <button type="button" role="switch" aria-checked="{{ $discount->is_active ? 'true' : 'false' }}"
                                    aria-label="Aktifkan diskon {{ $discount->name }}" wire:click="toggleActive({{ $discount->id }})" wire:loading.attr="disabled"
                                    class="flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2">
                                    <span @class(['flex h-6 w-10 items-center rounded-full p-0.5 transition-colors', 'bg-emerald-600' => $discount->is_active, 'bg-zinc-300' => ! $discount->is_active])>
                                        <span @class(['size-5 rounded-full bg-white shadow-sm transition-transform', 'translate-x-4' => $discount->is_active])></span>
                                    </span>
                                </button>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-start gap-1">
                                    <button type="button" wire:click="showDetail({{ $discount->id }})" class="admin-button font-medium" aria-label="Detail diskon {{ $discount->name }}">Detail</button>
                                    <a href="{{ route('admin.discounts.edit', $discount) }}" class="admin-button font-medium" aria-label="Ubah diskon {{ $discount->name }}">Ubah</a>
                                    <button type="button" wire:click="confirmDelete({{ $discount->id }})" class="admin-button font-medium text-destructive" aria-label="Hapus diskon {{ $discount->name }}">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-14 text-center text-zinc-500">Belum ada diskon yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center gap-4 border-t border-border px-5 py-4 text-xs text-zinc-500">
            <div class="flex items-center gap-2">
                <label for="pageSize">Per halaman</label>
                <select id="pageSize" wire:model="pageSize" wire:change="applyPageSize"
                    class="min-h-11 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 focus:outline-2 focus:outline-offset-2 focus:outline-zinc-300">
                    @foreach ($pageSizes as $size)
                        <option value="{{ $size }}">{{ $size }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0 flex-1 basis-64">
                @if ($discounts->hasPages())
                    {{ $discounts->onEachSide(1)->links('admin.discounts.pagination') }}
                @else
                    {{ $discounts->total() }} diskon
                @endif
            </div>
            @error('pageSize') <p role="alert" class="w-full text-sm text-destructive">{{ $message }}</p> @enderror
        </div>
    </section>
</div>

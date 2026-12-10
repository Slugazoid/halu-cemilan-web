<div class="grid min-w-0 gap-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h1 class="text-2xl font-semibold tracking-tight">Banner promo</h1><p class="mt-1 text-sm text-muted-foreground">{{ $activeCount }} banner diaktifkan · Maksimal 5, termasuk yang terjadwal.</p></div>
        <a href="{{ route('admin.banners.create') }}" class="admin-button admin-button-primary">Tambah banner</a>
    </div>
    @if (session('status')) <x-admin.toast :message="session('status')" /> @endif
    @include('livewire.admin.banner-active-limit')
    @if ($detail)
        <dialog x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.closeDetail()" aria-labelledby="banner-detail-title" class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-xl border border-border bg-white p-6 shadow-xl backdrop:bg-black/40">
            <div class="flex items-start justify-between gap-3"><h2 id="banner-detail-title" class="break-words text-xl font-semibold">{{ $detail->title }}</h2><button type="button" autofocus wire:click="closeDetail" class="admin-button admin-button-outline">Tutup</button></div>
            @if ($detail->image_path)<img src="{{ asset('storage/'.$detail->image_path) }}" alt="{{ $detail->alt_text }}" class="mt-5 aspect-2/1 w-full rounded-lg border border-border object-contain bg-zinc-50">@else<p class="mt-5 text-sm text-zinc-500">Gambar sedang diproses.</p>@endif
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-zinc-500">Teks alt</dt><dd class="break-words">{{ $detail->alt_text }}</dd></div><div><dt class="text-zinc-500">Tujuan</dt><dd>{{ $detail->targetLabel() }}</dd></div>
                <div><dt class="text-zinc-500">Status periode</dt><dd>{{ $detail->status()->label() }}</dd></div><div><dt class="text-zinc-500">Penayangan saat ini</dt><dd>{{ in_array($detail->id, $displayableIds, true) ? 'Siap ditayangkan' : 'Tidak ditayangkan' }}</dd></div>
                <div><dt class="text-zinc-500">Mulai ({{ config('app.timezone') }})</dt><dd>{{ $detail->starts_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Langsung' }}</dd></div><div><dt class="text-zinc-500">Selesai</dt><dd>{{ $detail->ends_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Tanpa batas akhir' }}</dd></div>
            </dl>
        </dialog>
    @endif
    @if ($deleting)
        <dialog x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.cancelDelete()" aria-labelledby="banner-delete-title" class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-border bg-white p-6 shadow-xl backdrop:bg-black/40">
            <div class="grid gap-4"><h2 id="banner-delete-title" class="break-words text-lg font-semibold">Hapus banner {{ $deleting->title }}?</h2><p class="text-sm text-zinc-600">Banner dan gambarnya akan dihapus.</p><div class="flex justify-end gap-2"><button type="button" autofocus wire:click="cancelDelete" class="admin-button admin-button-outline">Batal</button><button type="button" wire:click="delete" wire:loading.attr="disabled" class="admin-button bg-red-700 text-white">Ya, hapus banner</button></div></div>
        </dialog>
    @endif
    <section aria-label="Daftar banner promo" class="min-w-0 rounded-xl border border-border bg-white shadow-xs">
        <form wire:submit="applyFilters" class="flex flex-wrap gap-3 border-b border-border p-4 sm:p-5">
            <label for="bannerSearch" class="sr-only">Cari judul banner</label><input id="bannerSearch" wire:model.live.debounce.350ms="search" type="search" maxlength="80" placeholder="Cari judul banner…" class="admin-input min-w-0 flex-1 basis-56 border-zinc-200">
            <label for="bannerStatus" class="sr-only">Filter status banner</label><select id="bannerStatus" wire:model="statusFilter" wire:change="applyFilters" class="admin-input w-auto border-zinc-200"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach</select>
            <button class="admin-button admin-button-outline">Cari</button>
        </form>
        @foreach (['sorting', 'search', 'statusFilter'] as $field)
            @error($field)<p role="alert" class="px-5 pt-3 text-sm text-destructive">{{ $message }}</p>@enderror
        @endforeach
        <p class="px-5 py-3 text-xs text-zinc-500">{{ $search !== '' || $statusFilter !== '' ? 'Kosongkan pencarian dan filter untuk mengatur urutan banner.' : 'Seret ikon ⋮⋮ untuk mengatur urutan banner.' }}</p>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel banner promo">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="border-y border-border bg-zinc-50 text-xs text-zinc-500"><tr><th scope="col" class="w-12 px-4 py-4"><span class="sr-only">Urutan</span></th><th scope="col" class="w-36 px-4 py-4 font-medium">Gambar</th><th scope="col" class="w-48 px-4 py-4 font-medium">Banner</th>@foreach (['Periode', 'Status', 'Diaktifkan', 'Tindakan'] as $heading)<th scope="col" class="px-4 py-4 font-medium">{{ $heading }}</th>@endforeach</tr></thead>
                <tbody wire:sort="sortBanner" class="divide-y divide-zinc-100">
                    @forelse ($banners as $banner)
                        @php
                            $status = $banner->status();
                            $badge = match ($status->value) {
                                'active' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                'scheduled' => 'bg-sky-50 text-sky-800 ring-sky-200',
                                'expired' => 'bg-amber-50 text-amber-800 ring-amber-200',
                                default => 'bg-zinc-100 text-zinc-600 ring-zinc-200',
                            };
                        @endphp
                        <tr wire:key="banner-{{ $banner->id }}" wire:sort:item="{{ $banner->id }}" class="hover:bg-zinc-50/60">
                            <td class="px-4 py-4">@if ($search === '' && $statusFilter === '')<span wire:sort:handle role="img" aria-label="Seret banner {{ $banner->title }}" title="Seret untuk mengubah urutan" class="grid min-h-11 w-6 cursor-grab select-none place-items-center text-lg text-zinc-400">⋮⋮</span>@else<span class="text-xs text-zinc-400">{{ $banner->sort_order }}</span>@endif</td>
                            <td class="px-4 py-4">@if ($banner->image_path)<img src="{{ asset('storage/'.$banner->image_path) }}" alt="{{ $banner->alt_text }}" loading="lazy" class="aspect-2/1 w-28 rounded-md border border-zinc-200 bg-zinc-50 object-cover">@else<div class="grid aspect-2/1 w-28 place-items-center rounded-md border border-zinc-200 bg-zinc-50 text-xs text-zinc-500">Diproses…</div>@endif</td>
                            <td class="max-w-56 px-4 py-4"><p class="break-words font-semibold">{{ $banner->title }}</p><p class="mt-1 line-clamp-2 text-xs text-zinc-500">{{ $banner->targetLabel() }}</p></td>
                            <td class="whitespace-nowrap px-4 py-4 text-xs text-zinc-600"><p>{{ $banner->starts_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Langsung' }}</p><p class="mt-1">{{ $banner->ends_at ? 's.d. '.$banner->ends_at->timezone(config('app.timezone'))->format('d M Y, H:i') : 'Tanpa batas akhir' }}</p></td>
                            <td class="px-4 py-4"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $badge }}">{{ $status->label() }}</span>@if ($status->value === 'active' && ! in_array($banner->id, $displayableIds, true))<p class="mt-2 max-w-40 text-xs text-amber-700">{{ $banner->image_path === '' ? 'Menunggu gambar diproses.' : 'Tujuan belum tersedia; banner tidak ditayangkan.' }}</p>@endif</td>
                            <td class="px-4 py-4"><button type="button" role="switch" aria-checked="{{ $banner->is_active ? 'true' : 'false' }}" aria-label="Aktifkan banner {{ $banner->title }}" wire:click="toggleActive({{ $banner->id }})" wire:loading.attr="disabled" class="flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2"><span @class(['flex h-6 w-10 items-center rounded-full p-0.5 transition-colors', 'bg-emerald-600' => $banner->is_active, 'bg-zinc-300' => ! $banner->is_active])><span @class(['size-5 rounded-full bg-white shadow-sm transition-transform', 'translate-x-4' => $banner->is_active])></span></span></button></td>
                            <td class="px-4 py-4"><div class="flex justify-start gap-1"><button type="button" wire:click="showDetail({{ $banner->id }})" class="admin-button font-medium" aria-label="Detail banner {{ $banner->title }}">Detail</button><a href="{{ route('admin.banners.edit', $banner) }}" class="admin-button font-medium" aria-label="Ubah banner {{ $banner->title }}">Ubah</a><button type="button" wire:click="confirmDelete({{ $banner->id }})" class="admin-button font-medium text-destructive" aria-label="Hapus banner {{ $banner->title }}">Hapus</button></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-14 text-center text-zinc-500">Belum ada banner yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center gap-4 border-t border-border px-5 py-4 text-xs text-zinc-500">
            <div class="flex items-center gap-2"><label for="pageSize">Per halaman</label><select id="pageSize" wire:model="pageSize" wire:change="applyPageSize" class="min-h-11 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900">@foreach ([10,20,50,100] as $size)<option value="{{ $size }}">{{ $size }}</option>@endforeach</select></div>
            <div class="min-w-0 flex-1 basis-64">@if ($banners->hasPages()){{ $banners->links('admin.banners.pagination') }}@else{{ $banners->total() }} banner @endif</div>
            @error('pageSize')<p role="alert" class="text-destructive">{{ $message }}</p>@enderror
        </div>
    </section>
</div>

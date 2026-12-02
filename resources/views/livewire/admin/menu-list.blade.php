<div class="grid gap-4">
    @if (session('status'))
        <x-admin.toast :message="session('status')" />
    @endif

    <section class="min-w-0 rounded-xl border border-border bg-card shadow-xs" aria-label="Daftar menu">
        <div class="flex flex-wrap items-center gap-3 border-b border-border p-4 sm:p-5">
            <label for="search" class="sr-only">Cari nama menu</label>
            <input id="search" wire:model.live.debounce.350ms="search" type="search" maxlength="80"
                placeholder="Cari nama menu…" class="admin-input min-w-0 flex-1 basis-56 border-zinc-200">

            <label for="categoryFilter" class="sr-only">Kategori</label>
            <select id="categoryFilter" wire:model.live="categoryFilter" class="admin-input w-auto border-zinc-200">
                <option value="">Semua kategori</option>
                @foreach ($categories as $row)
                    <option value="{{ $row->id }}">{{ $row->name }}</option>
                @endforeach
            </select>

            <label for="statusFilter" class="sr-only">Status</label>
            <select id="statusFilter" wire:model.live="statusFilter" class="admin-input w-auto border-zinc-200">
                <option value="">Semua status</option>
                @foreach (\App\Livewire\Admin\MenuList::STATUSES as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>

            <label for="sort" class="sr-only">Urutkan</label>
            <select id="sort" wire:model.live="sort" class="admin-input w-auto border-zinc-200">
                @foreach (\App\Livewire\Admin\MenuList::SORTS as $value => $label)
                    <option value="{{ $value }}">Urut: {{ $label }}</option>
                @endforeach
            </select>

            <span wire:loading.delay wire:target="search,categoryFilter,statusFilter,sort" role="status" class="text-xs text-zinc-500">Memuat…</span>

            @if ($filtered || $sort !== 'manual')
                <button type="button" wire:click="clearFilters" class="min-h-11 px-1 text-sm text-zinc-500 underline-offset-4 hover:text-zinc-900 hover:underline">Reset</button>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-border bg-zinc-50/70 px-4 py-2.5 text-xs text-muted-foreground sm:px-5">
            <p aria-live="polite">
                @if ($filtered)
                    {{ $items->total() }} dari {{ $totalMenus }} menu cocok
                @else
                    {{ $totalMenus }} menu
                @endif
            </p>
            <p>Menu unggulan: {{ $featuredCount }} dari {{ $maxFeatured }}. Tampil di beranda.</p>
            @if ($canDrag && $items->total() > 1)
                <p class="hidden md:block">Seret ikon ⋮⋮ untuk mengatur urutan di situs.</p>
            @elseif ($items->total() > 1)
                <p class="hidden md:block">Seret urutan hanya bisa di tampilan "Urutan di situs" tanpa filter.</p>
            @endif
        </div>

        @error('featured') <p role="alert" class="px-5 pt-3 text-sm text-destructive">{{ $message }}</p> @enderror

        <ul class="divide-y divide-zinc-100 md:hidden" aria-label="Daftar menu">
            @foreach ($items as $product)
                <li wire:key="card-{{ $product->id }}" class="grid gap-3 p-4">
                    <a href="{{ route('admin.menu.show', $product) }}" class="flex min-w-0 items-center gap-3">
                        @if ($product->photo_url)
                            <img src="{{ $product->photo_url }}" alt="" width="56" height="56" loading="lazy" class="size-14 shrink-0 rounded-lg object-cover">
                        @else
                            <span aria-hidden="true" class="grid size-14 shrink-0 place-items-center rounded-lg bg-zinc-100 text-zinc-400"><x-admin.icon name="image" /></span>
                        @endif
                        <span class="grid min-w-0">
                            <span class="break-words font-medium">{{ $product->name }}</span>
                            <span class="text-sm text-muted-foreground">{{ $product->category?->name ?? '—' }} · Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                            @if ($product->labels)
                                <span class="text-xs text-muted-foreground">{{ implode(', ', $product->labels) }}</span>
                            @endif
                        </span>
                    </a>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" wire:click="toggleVisibility({{ $product->id }})" wire:loading.attr="disabled" aria-pressed="{{ $product->is_visible ? 'true' : 'false' }}"
                            @class(['inline-flex min-h-9 cursor-pointer items-center rounded-full border px-2.5 text-xs font-medium', 'border-sky-200 bg-sky-50 text-sky-800' => $product->is_visible, 'border-zinc-200 bg-white text-zinc-500' => ! $product->is_visible])>{{ $product->is_visible ? 'Tampil' : 'Tersembunyi' }}</button>
                        <button type="button" wire:click="toggleAvailability({{ $product->id }})" wire:loading.attr="disabled" aria-pressed="{{ $product->is_available ? 'true' : 'false' }}"
                            @class(['inline-flex min-h-9 cursor-pointer items-center rounded-full border px-2.5 text-xs font-medium', 'border-emerald-200 bg-emerald-50 text-emerald-800' => $product->is_available, 'border-red-200 bg-red-50 text-red-700' => ! $product->is_available])>{{ $product->is_available ? 'Tersedia' : 'Habis' }}</button>
                        <button type="button" wire:click="toggleFeatured({{ $product->id }})" wire:loading.attr="disabled" aria-pressed="{{ $product->is_featured ? 'true' : 'false' }}"
                            @class(['inline-flex min-h-9 cursor-pointer items-center rounded-full border px-2.5 text-xs font-medium', 'border-amber-200 bg-amber-50 text-amber-800' => $product->is_featured, 'border-zinc-200 bg-white text-zinc-500' => ! $product->is_featured])>{{ $product->is_featured ? '★ Unggulan' : '☆ Unggulan' }}</button>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.menu.edit', $product) }}" class="admin-button admin-button-outline flex-1">Ubah</a>
                        <a href="{{ route('admin.menu.show', $product) }}" class="admin-button admin-button-outline flex-1">Detail</a>
                    </div>
                </li>
            @endforeach
            @if ($items->isEmpty())
                <li class="p-6 text-center text-sm text-muted-foreground">
                    {{ $filtered ? 'Tidak ada menu yang cocok.' : ($categories->isEmpty() ? 'Belum ada kategori. Buat kategori dulu lewat tab Kategori.' : 'Belum ada menu. Tekan Tambah menu.') }}
                </li>
            @endif
        </ul>

        <div class="hidden overflow-x-auto focus-visible:outline-2 md:block" tabindex="0" role="region" aria-label="Tabel menu, geser untuk melihat semua kolom">
            <table class="w-full min-w-[940px] border-collapse text-left text-sm">
                <caption class="sr-only">Daftar menu toko</caption>
                <thead class="border-b border-border bg-zinc-50/70 text-xs font-medium text-zinc-500">
                    <tr>
                        @if ($canDrag)
                            <th scope="col" class="w-10 pl-3"><span class="sr-only">Urutan</span></th>
                        @endif
                        <th scope="col" class="px-4 py-3 font-medium">Menu</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kategori</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Harga</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status cepat</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Tindakan</th>
                    </tr>
                </thead>
                <tbody @if ($canDrag) wire:sort="sortItem" @endif class="divide-y divide-zinc-100">
                    @forelse ($items as $product)
                        <tr wire:key="item-{{ $product->id }}" @if ($canDrag) wire:sort:item="{{ $product->id }}" @endif class="align-middle transition-colors hover:bg-zinc-50/70">
                            @if ($canDrag)
                                <td class="pl-3">
                                    <span wire:sort:handle role="img" aria-label="Seret untuk mengubah urutan" title="Seret untuk mengubah urutan" class="grid min-h-11 cursor-grab select-none place-items-center text-muted-foreground">⋮⋮</span>
                                </td>
                            @endif
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.menu.show', $product) }}" class="group flex min-w-0 items-center gap-3">
                                    @if ($product->photo_url)
                                        <img src="{{ $product->photo_url }}" alt="" width="48" height="48" loading="lazy" class="size-12 shrink-0 rounded-lg object-cover">
                                    @else
                                        <span aria-hidden="true" class="grid size-12 shrink-0 place-items-center rounded-lg bg-zinc-100 text-zinc-400"><x-admin.icon name="image" /></span>
                                    @endif
                                    <span class="grid min-w-0">
                                        <span class="break-words font-medium group-hover:underline group-hover:underline-offset-4">{{ $product->name }}</span>
                                        <span class="text-xs text-muted-foreground">
                                            {{ $product->weight_grams }} g{{ $product->labels ? ' · '.implode(', ', $product->labels) : '' }}
                                        </span>
                                    </span>
                                </a>
                            </td>
                            <td class="px-4 py-3 text-zinc-600">{{ $product->category?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex gap-1.5 whitespace-nowrap">
                                    <button type="button" wire:click="toggleVisibility({{ $product->id }})" wire:loading.attr="disabled"
                                        aria-pressed="{{ $product->is_visible ? 'true' : 'false' }}" title="Klik untuk {{ $product->is_visible ? 'menyembunyikan dari' : 'menampilkan di' }} situs"
                                        @class(['inline-flex min-h-9 cursor-pointer items-center rounded-full border px-2.5 text-xs font-medium disabled:cursor-wait', 'border-sky-200 bg-sky-50 text-sky-800' => $product->is_visible, 'border-zinc-200 bg-white text-zinc-500' => ! $product->is_visible])>
                                        {{ $product->is_visible ? 'Tampil' : 'Tersembunyi' }}
                                    </button>
                                    <button type="button" wire:click="toggleAvailability({{ $product->id }})" wire:loading.attr="disabled"
                                        aria-pressed="{{ $product->is_available ? 'true' : 'false' }}" title="Klik untuk menandai {{ $product->is_available ? 'Habis' : 'Tersedia' }}"
                                        @class(['inline-flex min-h-9 cursor-pointer items-center rounded-full border px-2.5 text-xs font-medium disabled:cursor-wait', 'border-emerald-200 bg-emerald-50 text-emerald-800' => $product->is_available, 'border-red-200 bg-red-50 text-red-700' => ! $product->is_available])>
                                        {{ $product->is_available ? 'Tersedia' : 'Habis' }}
                                    </button>
                                    <button type="button" wire:click="toggleFeatured({{ $product->id }})" wire:loading.attr="disabled"
                                        aria-pressed="{{ $product->is_featured ? 'true' : 'false' }}" title="Menu unggulan tampil di beranda"
                                        @class(['inline-flex min-h-9 cursor-pointer items-center rounded-full border px-2.5 text-xs font-medium disabled:cursor-wait', 'border-amber-200 bg-amber-50 text-amber-800' => $product->is_featured, 'border-zinc-200 bg-white text-zinc-500' => ! $product->is_featured])>
                                        {{ $product->is_featured ? '★ Unggulan' : '☆ Unggulan' }}
                                    </button>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.menu.show', $product) }}" class="admin-button">Detail</a>
                                    <a href="{{ route('admin.menu.edit', $product) }}" class="admin-button admin-button-outline">Ubah</a>
                                    <button type="button" wire:click="archiveItem({{ $product->id }})" wire:confirm="Arsipkan menu {{ $product->name }}? Menu hilang dari situs, riwayat pesanan tetap aman." class="admin-button text-destructive">Arsipkan</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canDrag ? 6 : 5 }}" class="px-5 py-12 text-center">
                                @if ($filtered)
                                    <p class="font-medium">Tidak ada menu yang cocok.</p>
                                    <button type="button" wire:click="clearFilters" class="admin-button admin-button-outline mt-3">Hapus filter</button>
                                @elseif ($categories->isEmpty())
                                    <p class="font-medium">Belum ada kategori.</p>
                                    <p class="text-sm text-muted-foreground">Buat kategori dulu, lalu tambahkan menu pertama.</p>
                                    <a href="{{ route('admin.menu.categories') }}" class="admin-button admin-button-primary mt-3">Buat kategori</a>
                                @else
                                    <p class="font-medium">Belum ada menu.</p>
                                    <a href="{{ route('admin.menu.create') }}" class="admin-button admin-button-primary mt-3">Tambah menu pertama</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="border-t border-border p-4 sm:px-5">
                {{ $items->links() }}
            </div>
        @endif
    </section>
</div>

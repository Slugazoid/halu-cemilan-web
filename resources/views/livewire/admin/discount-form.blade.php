<div class="mx-auto grid w-full max-w-3xl gap-5">
    @error('nominalDiscount')
        <dialog x-data x-init="$el.showModal()" x-on:close="$wire.dismissNominalWarning(); document.getElementById('form.value').focus()" aria-labelledby="discount-warning-title" aria-describedby="discount-warning-description" class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-xl border border-border bg-white p-6 text-foreground shadow-xl backdrop:bg-black/40">
            <div class="grid gap-4">
                <h2 id="discount-warning-title" class="text-lg font-semibold">Potongan belum bisa disimpan</h2>
                <p id="discount-warning-description" class="text-sm leading-relaxed text-zinc-600">{{ $message }}</p>
                <button type="button" autofocus x-on:click="$el.closest('dialog').close()" class="admin-button admin-button-primary justify-self-end">Perbaiki potongan</button>
            </div>
        </dialog>
    @enderror
    <div class="grid gap-2">
        <a href="{{ route('admin.promo') }}" class="justify-self-start py-2 text-sm text-zinc-500 underline underline-offset-4">Kembali ke daftar diskon</a>
        <h1 class="text-2xl font-semibold tracking-tight">{{ $editingId ? 'Ubah diskon' : 'Tambah diskon' }}</h1>
        <p class="text-sm text-muted-foreground">Potongan berlaku pada harga dasar menu. Tambahan harga varian tetap utuh.</p>
    </div>

    <form wire:submit="save" class="grid gap-5">
        <x-admin.card title="Informasi diskon">
            <x-admin.field name="form.name" label="Nama diskon">
                <input id="form.name" wire:model="form.name" type="text" maxlength="80" class="admin-input" placeholder="Contoh: Promo akhir pekan" required>
            </x-admin.field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="form.type" label="Jenis potongan">
                    <select id="form.type" wire:model.live="form.type" class="admin-input">
                        <option value="percent">Persentase (%)</option>
                        <option value="fixed">Nominal (Rp)</option>
                    </select>
                </x-admin.field>
                <x-admin.field name="form.value" :label="$form['type'] === 'percent' ? 'Besar diskon (%)' : 'Besar potongan (Rp)'">
                    <input id="form.value" wire:model.live.debounce.350ms="form.value" type="number" min="1" max="{{ $form['type'] === 'percent' ? 90 : 4294967295 }}" step="1" class="admin-input" required>
                </x-admin.field>
            </div>
            <p class="text-xs leading-relaxed text-zinc-500">Diskon 1–90% atau nominal di bawah harga menu. Harga akhir dibulatkan turun per Rp100, paling rendah Rp100.</p>
        </x-admin.card>

        <x-admin.card title="Menu yang mendapat diskon">
            <x-admin.field name="targetType" label="Terapkan ke">
                <select id="targetType" wire:model.live="targetType" class="admin-input">
                    <option value="menu">Menu pilihan</option>
                    <option value="category">Satu kategori</option>
                </select>
            </x-admin.field>

            @if ($targetType === 'category')
                <label for="categoryTarget" class="text-sm font-medium">Kategori</label>
                <select id="categoryTarget" wire:model.live="targetIds.0" class="admin-input">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-zinc-500">Berlaku untuk menu dalam kategori ini, termasuk menu yang ditambahkan kemudian.</p>
            @else
                <div class="grid gap-2">
                    <label for="menuSearch" class="text-sm font-medium">Cari menu</label>
                    <input id="menuSearch" type="search" wire:model.live.debounce.350ms="menuSearch" maxlength="80" placeholder="Ketik nama menu…" class="admin-input" aria-describedby="menuSelectionHint">
                    <p id="menuSelectionHint" class="text-xs text-zinc-500">{{ count($targetIds) }} menu dipilih. Pilihan tetap tersimpan saat mencari menu lain.</p>
                </div>
                <fieldset class="grid max-h-72 gap-1 overflow-y-auto rounded-lg border border-border p-2">
                    <legend class="sr-only">Pilih menu</legend>
                    @forelse ($menus as $menu)
                        <label wire:key="discount-menu-{{ $menu->id }}" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-md px-2 hover:bg-zinc-50">
                            <input type="checkbox" wire:model.live="targetIds" value="{{ $menu->id }}" class="size-4 rounded border-zinc-300 accent-zinc-900">
                            <span class="flex-1 text-sm">{{ $menu->name }}</span>
                            <span class="text-xs text-zinc-500">{{ \App\Support\Rupiah::format($menu->price) }}</span>
                        </label>
                    @empty
                        <p class="p-3 text-sm text-zinc-500">{{ trim($menuSearch) !== '' ? 'Tidak ada menu yang cocok. Coba nama lain.' : 'Tambahkan menu terlebih dahulu.' }}</p>
                    @endforelse
                </fieldset>
            @endif
            @error('targetIds') <p role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
            @error('targetIds.*') <p role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
        </x-admin.card>

        @if ($pricePreview->isNotEmpty())
            <x-admin.card title="Pratinjau harga">
                <p class="text-xs text-zinc-500">Hasil diskon ini setelah pembulatan, tanpa tambahan varian. Jika ada diskon lain yang aktif, sistem memakai potongan terbesar.</p>
                <div class="max-h-80 overflow-auto rounded-lg border border-border" tabindex="0" role="region" aria-label="Pratinjau harga menu setelah diskon">
                    <table class="w-full min-w-[480px] text-left text-sm">
                        <thead class="sticky top-0 bg-zinc-50 text-xs text-zinc-500">
                            <tr>
                                <th scope="col" class="px-3 py-3 font-medium">Menu</th>
                                <th scope="col" class="px-3 py-3 text-right font-medium">Harga normal</th>
                                <th scope="col" class="px-3 py-3 text-right font-medium">Potongan akhir</th>
                                <th scope="col" class="px-3 py-3 text-right font-medium">Harga setelah diskon</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($pricePreview as $preview)
                                <tr wire:key="discount-price-preview-{{ $preview['id'] }}">
                                    <td class="px-3 py-3">{{ $preview['name'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right text-zinc-500">{{ \App\Support\Rupiah::format($preview['base_price']) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $preview['savings'] !== null ? \App\Support\Rupiah::format($preview['savings']) : '—' }}</td>
                                    <td class="px-3 py-3 text-right font-medium {{ $preview['price'] === null ? 'text-zinc-500' : 'text-emerald-700' }}">{{ $preview['price'] !== null ? \App\Support\Rupiah::format($preview['price']) : 'Periksa nilai diskon' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-admin.card>
        @endif

        <x-admin.card title="Periode dan aktivasi">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.date-time-field name="form.starts_at" label="Mulai berlaku" required />
                <x-admin.date-time-field name="form.ends_at" label="Selesai (opsional)" />
            </div>
            <p class="text-xs text-zinc-500">Waktu mengikuti zona waktu toko ({{ config('app.timezone') }}). Kosongkan waktu selesai untuk berlaku tanpa batas akhir.</p>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm">
                <input type="checkbox" wire:model="form.is_active" aria-describedby="discountActivationHint" class="size-4 rounded border-zinc-300 accent-zinc-900">
                Aktifkan diskon sesuai periode
            </label>
            <p id="discountActivationHint" class="text-xs leading-relaxed text-zinc-500">Jika dicentang, diskon berlaku otomatis selama periode yang ditentukan. Jika tidak dicentang, diskon tetap disimpan tetapi tidak berlaku, meskipun sudah masuk periode.</p>
        </x-admin.card>

        <div class="flex flex-wrap justify-end gap-2">
            <a href="{{ route('admin.promo') }}" class="admin-button admin-button-outline">Batal</a>
            <button class="admin-button admin-button-primary" wire:loading.attr="disabled" wire:target="save">Simpan diskon</button>
        </div>
    </form>
</div>

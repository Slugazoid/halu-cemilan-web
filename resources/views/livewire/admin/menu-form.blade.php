<form wire:submit="saveItem" class="grid gap-5">
    @if (session('status'))
        <x-admin.toast :message="session('status')" />
    @endif

    @if ($categories->isEmpty())
        <x-admin.card>
            <p class="font-medium">Belum ada kategori.</p>
            <p class="text-sm text-muted-foreground">Setiap menu harus masuk satu kategori. Buat kategori dulu.</p>
            <a href="{{ route('admin.menu.categories') }}" class="admin-button admin-button-primary justify-self-start">Buat kategori</a>
        </x-admin.card>
    @endif

    <x-admin.card title="Informasi dasar">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.field name="item.name" label="Nama menu" class="sm:col-span-2">
                <input id="item.name" wire:model="item.name" class="admin-input" maxlength="80" required placeholder="mis. Basreng Pedas Daun Jeruk">
            </x-admin.field>
            <x-admin.field name="item.category_id" label="Kategori">
                <select id="item.category_id" wire:model="item.category_id" class="admin-input" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $row)
                        <option value="{{ $row->id }}">{{ $row->name }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field name="item.slug" label="Alamat halaman (slug)">
                <input id="item.slug" wire:model="item.slug" class="admin-input" maxlength="60" placeholder="kosongkan = otomatis dari nama">
                @if ($currentSlug)
                    <p class="text-xs text-muted-foreground">Sekarang: /menu/{{ $currentSlug }}. Jika diubah, alamat lama otomatis dialihkan.</p>
                @endif
            </x-admin.field>
            <x-admin.field name="item.price" label="Harga (Rp)">
                <input id="item.price" wire:model="item.price" class="admin-input" type="number" min="1" max="4294967295" inputmode="numeric" required placeholder="mis. 12000">
            </x-admin.field>
            <x-admin.field name="item.weight_grams" label="Berat bersih (gram)">
                <input id="item.weight_grams" wire:model="item.weight_grams" class="admin-input" type="number" min="1" max="65535" inputmode="numeric" required placeholder="mis. 100">
            </x-admin.field>
            <x-admin.field name="item.description" label="Deskripsi menu" class="sm:col-span-2">
                <textarea id="item.description" wire:model="item.description" class="admin-input" rows="3" maxlength="5000" placeholder="Rasa, tekstur, cocok untuk apa…"></textarea>
            </x-admin.field>
            <x-admin.field name="item.ingredients" label="Komposisi (opsional)">
                <textarea id="item.ingredients" wire:model="item.ingredients" class="admin-input" rows="2" maxlength="2000"></textarea>
            </x-admin.field>
            <x-admin.field name="item.shelf_life" label="Masa simpan (opsional)">
                <input id="item.shelf_life" wire:model="item.shelf_life" class="admin-input" maxlength="50" placeholder="mis. 3 bulan">
            </x-admin.field>
        </div>
    </x-admin.card>

    <x-admin.card title="Foto">
        <div class="grid gap-4 sm:grid-cols-[8rem_1fr] sm:items-start">
            <div class="grid size-32 place-items-center overflow-hidden rounded-lg border border-border bg-zinc-50 text-zinc-400">
                @if ($photo && $photo->isPreviewable())
                    <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau foto baru" class="size-full object-cover">
                @elseif ($currentPhoto)
                    <img src="{{ $currentPhoto }}" alt="Foto menu saat ini" class="size-full object-cover">
                @else
                    <span class="grid justify-items-center gap-1 text-xs"><x-admin.icon name="image" class="size-6" /> Belum ada foto</span>
                @endif
            </div>
            <div class="grid gap-4">
                <x-admin.field name="photo" label="Pilih foto (JPG/PNG/WebP, maks. 5 MB)">
                    <input id="photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="admin-input">
                    <p wire:loading wire:target="photo" class="text-xs text-muted-foreground">Mengunggah…</p>
                </x-admin.field>
                @if ($currentPhoto && ! $photo)
                    <button type="button" wire:click="removePhoto" wire:confirm="Hapus foto menu ini?" class="admin-button admin-button-outline justify-self-start">Hapus foto</button>
                @endif
                <x-admin.field name="item.photo_alt" label="Teks alternatif foto (opsional)">
                    <input id="item.photo_alt" wire:model="item.photo_alt" class="admin-input" maxlength="125" placeholder="kosongkan = pakai nama menu">
                </x-admin.field>
            </div>
        </div>
    </x-admin.card>

    <x-admin.card title="Varian / opsi">
        <p class="text-sm text-muted-foreground">Mis. level pedas atau ukuran. Pelanggan memilih satu opsi per grup; grup bertanda wajib harus dipilih sebelum masuk keranjang. Tambahan harga tidak ikut didiskon.</p>
        @foreach ($groups as $gi => $group)
            <div wire:key="group-{{ $group['id'] ?? 'baru-'.$gi }}" class="grid gap-3 rounded-lg border border-border p-3 sm:p-4">
                <div class="grid gap-3 sm:grid-cols-[1fr_auto_auto] sm:items-end">
                    <x-admin.field :name="'groups.'.$gi.'.name'" label="Nama grup">
                        <input id="groups.{{ $gi }}.name" wire:model="groups.{{ $gi }}.name" class="admin-input" maxlength="50" placeholder="mis. Level pedas">
                    </x-admin.field>
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="groups.{{ $gi }}.is_required" class="size-4"> Wajib dipilih
                    </label>
                    <button type="button" wire:click="removeGroup({{ $gi }})" wire:confirm="Hapus grup ini beserta opsinya?" class="admin-button admin-button-outline">Hapus grup</button>
                </div>
                @error('groups.'.$gi.'.options') <p role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
                @foreach ($group['options'] as $oi => $option)
                    <div wire:key="option-{{ $option['id'] ?? 'baru-'.$gi.'-'.$oi }}" class="grid grid-cols-2 items-end gap-2 sm:grid-cols-[1fr_8rem_8rem_auto]">
                        <x-admin.field :name="'groups.'.$gi.'.options.'.$oi.'.name'" label="Opsi" class="col-span-2 sm:col-span-1">
                            <input id="groups.{{ $gi }}.options.{{ $oi }}.name" wire:model="groups.{{ $gi }}.options.{{ $oi }}.name" class="admin-input" maxlength="50" placeholder="mis. Level 3">
                        </x-admin.field>
                        <x-admin.field :name="'groups.'.$gi.'.options.'.$oi.'.extra_price'" label="+ Harga (Rp)">
                            <input id="groups.{{ $gi }}.options.{{ $oi }}.extra_price" wire:model="groups.{{ $gi }}.options.{{ $oi }}.extra_price" class="admin-input" type="number" min="0" inputmode="numeric">
                        </x-admin.field>
                        <x-admin.field :name="'groups.'.$gi.'.options.'.$oi.'.extra_weight_grams'" label="+ Berat (g)">
                            <input id="groups.{{ $gi }}.options.{{ $oi }}.extra_weight_grams" wire:model="groups.{{ $gi }}.options.{{ $oi }}.extra_weight_grams" class="admin-input" type="number" min="0" max="65535" inputmode="numeric">
                        </x-admin.field>
                        <button type="button" wire:click="removeOption({{ $gi }}, {{ $oi }})" class="admin-button admin-button-outline col-span-2 sm:col-span-1" aria-label="Hapus opsi {{ $oi + 1 }}">Hapus</button>
                    </div>
                @endforeach
                <div>
                    <button type="button" wire:click="addOption({{ $gi }})" class="admin-button admin-button-outline">+ Tambah opsi</button>
                </div>
            </div>
        @endforeach
        <div>
            <button type="button" wire:click="addGroup" class="admin-button admin-button-outline">+ Tambah grup varian</button>
        </div>
    </x-admin.card>

    <x-admin.card title="Label dan status">
        <fieldset class="grid gap-1">
            <legend class="text-sm font-medium">Label</legend>
            <div class="flex flex-wrap gap-x-5">
                @foreach (\App\Models\MenuItem::LABELS as $label)
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="item.labels" value="{{ $label }}" class="size-4"> {{ $label }}
                    </label>
                @endforeach
            </div>
            @error('item.labels.*') <p role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
        </fieldset>
        <fieldset class="grid gap-1 border-t border-border pt-4">
            <legend class="sr-only">Status</legend>
            @foreach ([
                'is_visible' => ['Tampilkan di situs', 'Matikan untuk menyembunyikan menu tanpa menghapusnya.'],
                'is_available' => ['Tersedia', 'Matikan bila stok habis. Menu tetap tampil tapi tidak bisa dipesan.'],
                'is_featured' => ['Menu unggulan', 'Tampil di beranda. Terpakai '.$featuredCount.' dari '.$maxFeatured.'.'],
            ] as $flag => [$label, $hint])
                <label class="flex min-h-11 items-start gap-3 py-1 text-sm">
                    <input type="checkbox" wire:model="item.{{ $flag }}" class="mt-0.5 size-4">
                    <span class="grid"><span class="font-medium">{{ $label }}</span><span class="text-xs text-muted-foreground">{{ $hint }}</span></span>
                </label>
            @endforeach
            @error('item.is_featured') <p role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
        </fieldset>
    </x-admin.card>

    <details class="rounded-xl border border-border bg-card p-5 shadow-xs sm:p-6" @if ($errors->hasAny(['item.meta_title', 'item.meta_description'])) open @endif>
        <summary class="cursor-pointer font-semibold">SEO (opsional)</summary>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-admin.field name="item.meta_title" label="Judul SEO (maks. 70)">
                <input id="item.meta_title" wire:model="item.meta_title" class="admin-input" maxlength="70" placeholder="kosongkan = judul bawaan">
            </x-admin.field>
            <x-admin.field name="item.meta_description" label="Deskripsi SEO (maks. 170)">
                <textarea id="item.meta_description" wire:model="item.meta_description" class="admin-input" rows="2" maxlength="170" placeholder="kosongkan = deskripsi bawaan"></textarea>
            </x-admin.field>
        </div>
    </details>

    <div class="sticky bottom-0 z-10 -mx-4 flex flex-wrap items-center gap-2 border-t border-border bg-background/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6">
        <button class="admin-button admin-button-primary" wire:loading.attr="disabled" wire:target="saveItem,photo" @disabled($categories->isEmpty())>
            <span wire:loading.remove wire:target="saveItem">Simpan menu</span>
            <span wire:loading wire:target="saveItem">Menyimpan…</span>
        </button>
        <a href="{{ $menuItemId ? route('admin.menu.show', $menuItemId) : route('admin.menu') }}" class="admin-button">Batal</a>
        @if ($errors->any())
            <p role="alert" class="text-sm text-destructive">Ada isian yang perlu diperbaiki. Cek tanda merah di atas.</p>
        @endif
    </div>
</form>

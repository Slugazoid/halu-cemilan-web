<div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
    @if (session('status'))
        <x-admin.toast :message="session('status')" />
    @endif

    <section class="min-w-0 rounded-xl border border-border bg-card shadow-xs" aria-label="Daftar kategori">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border px-4 py-3 sm:px-5">
            <h2 class="font-semibold">{{ $categories->count() }} kategori</h2>
            @if ($categories->count() > 1)
                <p class="text-xs text-muted-foreground">Seret ikon ⋮⋮ untuk mengatur urutan.</p>
            @endif
        </div>
        @error('archive') <p role="alert" class="px-5 pt-3 text-sm text-destructive">{{ $message }}</p> @enderror
        <ul wire:sort="sortCategory" class="divide-y divide-zinc-100">
            @forelse ($categories as $row)
                <li wire:key="category-{{ $row->id }}" wire:sort:item="{{ $row->id }}"
                    @class(['flex flex-wrap items-center gap-3 px-3 py-2.5 sm:px-4', 'bg-sky-50/60' => $editingCategory === $row->id])>
                    <span wire:sort:handle role="img" aria-label="Seret untuk mengubah urutan" title="Seret untuk mengubah urutan" class="grid min-h-11 w-6 cursor-grab select-none place-items-center text-muted-foreground">⋮⋮</span>
                    <div class="grid min-w-0 flex-1">
                        <span class="break-words font-medium">{{ $row->name }}</span>
                        <span class="truncate text-xs text-muted-foreground">/menu/kategori/{{ $row->slug }}</span>
                    </div>
                    <a href="{{ route('admin.menu', ['kategori' => $row->id]) }}" class="text-sm text-zinc-600 underline-offset-4 hover:underline">{{ $row->menu_items_count }} menu</a>
                    <div class="flex gap-1">
                        <button type="button" wire:click="editCategory({{ $row->id }})" class="admin-button admin-button-outline">Ubah</button>
                        <button type="button" wire:click="archiveCategory({{ $row->id }})" wire:confirm="Arsipkan kategori {{ $row->name }}?" class="admin-button text-destructive">Arsipkan</button>
                    </div>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-sm text-muted-foreground">Belum ada kategori. Tambahkan lewat form di samping.</li>
            @endforelse
        </ul>
    </section>

    <x-admin.card :title="$editingCategory ? 'Ubah kategori' : 'Tambah kategori'" class="lg:sticky lg:top-20">
        <form wire:submit="saveCategory" class="grid gap-4">
            <x-admin.field name="category.name" label="Nama kategori">
                <input id="category.name" wire:model="category.name" class="admin-input" required maxlength="60" placeholder="mis. Basreng">
            </x-admin.field>
            <x-admin.field name="category.slug" label="Alamat halaman (slug)">
                <input id="category.slug" wire:model="category.slug" class="admin-input" maxlength="60" placeholder="kosongkan = otomatis dari nama">
                @if ($editingCategory)
                    <p class="text-xs text-muted-foreground">Jika diubah, alamat lama otomatis dialihkan ke alamat baru.</p>
                @endif
            </x-admin.field>
            <x-admin.field name="category.description" label="Deskripsi singkat (opsional)">
                <textarea id="category.description" wire:model="category.description" class="admin-input" rows="2"></textarea>
            </x-admin.field>
            <details class="grid gap-3 rounded-lg border border-border p-3" @if ($errors->hasAny(['category.meta_title', 'category.meta_description'])) open @endif>
                <summary class="cursor-pointer text-sm font-medium">SEO (opsional)</summary>
                <div class="mt-3 grid gap-3">
                    <x-admin.field name="category.meta_title" label="Judul SEO (maks. 70)">
                        <input id="category.meta_title" wire:model="category.meta_title" class="admin-input" maxlength="70" placeholder="kosongkan = judul bawaan">
                    </x-admin.field>
                    <x-admin.field name="category.meta_description" label="Deskripsi SEO (maks. 170)">
                        <textarea id="category.meta_description" wire:model="category.meta_description" class="admin-input" rows="2" maxlength="170" placeholder="kosongkan = deskripsi bawaan"></textarea>
                    </x-admin.field>
                </div>
            </details>
            <div class="flex flex-wrap gap-2">
                <button class="admin-button admin-button-primary" wire:loading.attr="disabled" wire:target="saveCategory">{{ $editingCategory ? 'Simpan perubahan' : 'Tambah kategori' }}</button>
                @if ($editingCategory)
                    <button type="button" wire:click="cancelCategory" class="admin-button">Batal</button>
                @endif
            </div>
        </form>
    </x-admin.card>
</div>

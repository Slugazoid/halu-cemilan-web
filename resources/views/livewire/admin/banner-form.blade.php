<div class="mx-auto grid w-full max-w-3xl gap-5">
    <a href="{{ route('admin.banner') }}" class="justify-self-start py-2 text-sm text-zinc-500 underline underline-offset-4">Kembali ke banner</a>
    <h1 class="text-2xl font-semibold">{{ $editingId ? 'Ubah banner' : 'Tambah banner' }}</h1>
    @include('livewire.admin.banner-active-limit')
    <form wire:submit="save" class="grid gap-5">
        <x-admin.card title="Gambar banner">
            <x-admin.field name="photo" label="Gambar">
                <input id="photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="admin-input" @required(! $editingId)>
            </x-admin.field>
            <p class="text-xs text-zinc-500">JPG, PNG, atau WebP. Maks. 2 MB, rasio 2:1 (contoh 1200 × 600 px).</p>
            <p wire:loading wire:target="photo" role="status" class="text-sm text-zinc-500">Mengunggah gambar…</p>
            @if ($photo && ! $errors->has('photo') && in_array($photo->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true))
                <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau gambar baru" class="aspect-2/1 w-full rounded-lg border border-border object-contain bg-zinc-50">
            @elseif ($editing?->image_path)
                <img src="{{ asset('storage/'.$editing->image_path) }}" alt="{{ $editing->alt_text }}" class="aspect-2/1 w-full rounded-lg border border-border object-contain bg-zinc-50">
                <p class="text-xs text-zinc-500">Kosongkan unggahan untuk memakai gambar saat ini.</p>
            @elseif ($editing)
                <p class="text-sm text-zinc-500">Gambar sedang diproses. Muat ulang setelah proses selesai.</p>
            @endif
            <x-admin.field name="form.alt_text" label="Teks alt">
                <input id="form.alt_text" wire:model="form.alt_text" maxlength="125" required class="admin-input" placeholder="Contoh: Promo paket camilan hemat akhir pekan">
            </x-admin.field>
            <p class="text-xs text-zinc-500">Deskripsi singkat gambar.</p>
            <x-admin.field name="form.title" label="Judul internal">
                <input id="form.title" wire:model="form.title" maxlength="80" required class="admin-input" placeholder="Contoh: Promo akhir pekan">
            </x-admin.field>
            <p class="text-xs text-zinc-500">Nama untuk pengelolaan banner, tidak ditampilkan di gambar.</p>
        </x-admin.card>
        <x-admin.card title="Tujuan banner">
            <x-admin.field name="form.link_type" label="Saat banner ditekan">
                <select id="form.link_type" wire:model.live="form.link_type" class="admin-input">
                    <option value="none">Tanpa tautan</option><option value="menu">Buka menu</option><option value="category">Buka kategori</option><option value="promo_page">Buka halaman Promo</option><option value="promo_code">Salin kode promo</option>
                </select>
            </x-admin.field>
            @if (in_array($form['link_type'], ['menu', 'category', 'promo_code'], true))
                <div class="grid gap-3">
                    <label for="targetSearch" class="sr-only">Cari tujuan banner</label>
                    <input id="targetSearch" wire:model.live.debounce.350ms="targetSearch" type="search" maxlength="80" class="admin-input" placeholder="Cari nama menu, kategori, atau kode promo…">
                    <x-admin.field name="form.target_id" label="Pilih tujuan">
                        <select id="form.target_id" wire:model="form.target_id" required class="admin-input"><option value="">Pilih tujuan</option>@foreach ($targetOptions as $option)<option value="{{ $option['id'] }}">{{ $option['label'] }}</option>@endforeach</select>
                    </x-admin.field>
                    <p class="text-xs text-zinc-500">Maksimal 50 hasil pencarian. Banner tidak ditayangkan jika tujuannya tidak tersedia.</p>
                </div>
            @endif
        </x-admin.card>
        <x-admin.card title="Periode dan aktivasi">
            <div class="grid gap-4 sm:grid-cols-2"><x-admin.date-time-field name="form.starts_at" label="Mulai tayang (opsional)" /><x-admin.date-time-field name="form.ends_at" label="Selesai tayang (opsional)" /></div>
            <p class="text-xs text-zinc-500">Zona waktu {{ config('app.timezone') }}. Mulai kosong = langsung; selesai kosong = tanpa batas akhir.</p>
            <label class="flex min-h-11 items-center gap-3 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-zinc-900">Aktifkan banner sesuai periode</label>
            @error('form.is_active') <p role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
        </x-admin.card>
        <div class="flex justify-end gap-2"><a href="{{ route('admin.banner') }}" class="admin-button admin-button-outline">Batal</a><button wire:loading.attr="disabled" wire:target="photo,save" class="admin-button admin-button-primary">Simpan banner</button></div>
    </form>
</div>

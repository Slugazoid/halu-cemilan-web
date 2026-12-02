<div class="mx-auto grid w-full max-w-3xl gap-5">
    <a href="{{ route('admin.promo-codes.index') }}" class="justify-self-start py-2 text-sm text-zinc-500 underline underline-offset-4">Kembali ke kode promo</a>
    <h1 class="text-2xl font-semibold">{{ $editingId ? 'Ubah kode promo' : 'Tambah kode promo' }}</h1>
    <form wire:submit="save" class="grid gap-5">
        <x-admin.card title="Informasi kode promo">
            <x-admin.field name="form.code" label="Kode promo">
                <input id="form.code" wire:model="form.code" maxlength="20" required class="admin-input uppercase" placeholder="Contoh: HEMAT10">
            </x-admin.field>
            <p class="text-xs text-zinc-500">4–20 huruf atau angka. Huruf besar dan kecil dianggap sama.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="form.type" label="Jenis potongan">
                    <select id="form.type" wire:model.live="form.type" class="admin-input"><option value="percent">Persentase (%)</option><option value="fixed">Nominal (Rp)</option></select>
                </x-admin.field>
                <x-admin.field name="form.value" :label="$form['type'] === 'percent' ? 'Besar potongan (%)' : 'Besar potongan (Rp)'">
                    <input id="form.value" wire:model="form.value" type="number" min="1" max="{{ $form['type'] === 'percent' ? 100 : 4294967295 }}" required class="admin-input">
                </x-admin.field>
            </div>
            @if ($form['type'] === 'percent')
                <x-admin.field name="form.max_discount" label="Maksimal potongan (Rp)">
                    <input id="form.max_discount" wire:model="form.max_discount" type="number" min="1" required class="admin-input" placeholder="Contoh: 10000">
                </x-admin.field>
            @endif
            <p class="text-xs text-zinc-500">Promo dihitung setelah diskon. Total belanja setelah promo tidak bisa minus.</p>
        </x-admin.card>
        <x-admin.card title="Syarat pemakaian">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['min_spend' => ['Minimal belanja (Rp, opsional)', 0], 'quota' => ['Kuota total (opsional)', 1], 'per_customer_limit' => ['Batas per nomor WhatsApp', 1]] as $field => [$label, $minimum])
                    <x-admin.field :name="'form.'.$field" :label="$label">
                        <input id="form.{{ $field }}" wire:model="form.{{ $field }}" type="number" min="{{ $minimum }}" max="{{ $field === 'per_customer_limit' ? 255 : 4294967295 }}" @required($field === 'per_customer_limit') @if ($field === 'quota') placeholder="Tanpa batas" @endif class="admin-input placeholder:text-zinc-400">
                    </x-admin.field>
                @endforeach
            </div>
            <p class="text-xs text-zinc-500">Kuota kosong = tanpa batas. Pemakaian dihitung per nomor WA (628…). Pesanan batal tetap dihitung.</p>
            <label class="flex min-h-11 items-center gap-3 text-sm"><input type="checkbox" wire:model="form.new_customers_only" class="size-4 accent-zinc-900">Khusus pelanggan baru</label>
            <p class="text-xs text-zinc-500">Nomor WA belum pernah digunakan untuk memesan.</p>
            @error('form.new_customers_only') <p role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
        </x-admin.card>
        <x-admin.card title="Periode dan aktivasi">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.date-time-field name="form.starts_at" label="Mulai berlaku" required />
                <x-admin.date-time-field name="form.ends_at" label="Selesai (opsional)" />
            </div>
            <p class="text-xs text-zinc-500">Zona waktu {{ config('app.timezone') }}. Waktu selesai kosong = tanpa batas akhir.</p>
            <label class="flex min-h-11 items-center gap-3 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-zinc-900">Aktifkan kode promo sesuai periode</label>
            @error('form.is_active') <p role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
        </x-admin.card>
        <div class="flex justify-end gap-2"><a href="{{ route('admin.promo-codes.index') }}" class="admin-button admin-button-outline">Batal</a><button wire:loading.attr="disabled" class="admin-button admin-button-primary">Simpan kode promo</button></div>
    </form>
</div>

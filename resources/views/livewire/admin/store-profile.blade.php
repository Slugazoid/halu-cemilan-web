<div>
    @if (session('status'))
        <x-admin.toast :message="session('status')" />
    @endif

    <form wire:submit="save" class="grid max-w-2xl gap-5">
        <x-admin.card title="Hero beranda">
            <x-admin.field name="fields.name" label="Nama toko">
                <input id="fields.name" wire:model="fields.name" class="admin-input" maxlength="100">
            </x-admin.field>
            <x-admin.field name="fields.tagline" label="Tagline">
                <input id="fields.tagline" wire:model="fields.tagline" class="admin-input" maxlength="150">
            </x-admin.field>
            <x-admin.field name="cover" label="Foto sampul (JPG/PNG/WebP, maks. 5 MB)">
                <input id="cover" type="file" wire:model="cover" class="admin-input" accept="image/jpeg,image/png,image/webp">
                @if ($store->cover_url)
                    <img src="{{ $store->cover_url }}" alt="Foto sampul saat ini" class="max-h-40 rounded-lg">
                    <button type="button" wire:click="removePhoto('cover')" wire:confirm="Hapus foto sampul?" class="admin-button justify-self-start text-destructive">Hapus foto</button>
                @endif
            </x-admin.field>
        </x-admin.card>

        <x-admin.card title="Tentang kami">
            <x-admin.field name="fields.description" label="Cerita usaha">
                <textarea id="fields.description" wire:model="fields.description" class="admin-input" rows="5"></textarea>
            </x-admin.field>
            <x-admin.field name="highlights" label="Keunggulan (satu baris satu poin)">
                <textarea id="highlights" wire:model="highlights" class="admin-input" rows="4"></textarea>
            </x-admin.field>
            <x-admin.field name="aboutPhoto" label="Foto tentang kami">
                <input id="aboutPhoto" type="file" wire:model="aboutPhoto" class="admin-input" accept="image/jpeg,image/png,image/webp">
                @if ($store->about_photo_url)
                    <img src="{{ $store->about_photo_url }}" alt="Foto tentang kami saat ini" class="max-h-40 rounded-lg">
                    <button type="button" wire:click="removePhoto('aboutPhoto')" wire:confirm="Hapus foto tentang kami?" class="admin-button justify-self-start text-destructive">Hapus foto</button>
                @endif
            </x-admin.field>
        </x-admin.card>

        <x-admin.card title="Lokasi & jam buka">
            <x-admin.field name="fields.address" label="Alamat toko">
                <textarea id="fields.address" wire:model="fields.address" class="admin-input" rows="2"></textarea>
            </x-admin.field>
            <x-admin.field name="fields.city" label="Kota">
                <input id="fields.city" wire:model="fields.city" class="admin-input" maxlength="100">
            </x-admin.field>
            <x-admin.field name="fields.maps_url" label="Tautan Google Maps (https)">
                <input id="fields.maps_url" type="url" wire:model="fields.maps_url" class="admin-input">
            </x-admin.field>
            <p class="text-sm text-muted-foreground">Jam buka hanya sebagai info. Tulis misalnya 08.00–17.00 atau Libur.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach (\App\Models\StoreSetting::DAYS as $day => $label)
                    <x-admin.field :name="'hours.'.$day" :label="$label" wire:key="hours-{{ $day }}">
                        <input id="hours.{{ $day }}" wire:model="hours.{{ $day }}" class="admin-input" maxlength="50">
                    </x-admin.field>
                @endforeach
            </div>
        </x-admin.card>

        <x-admin.card title="Sosial media & marketplace">
            <p class="text-sm text-muted-foreground">Nomor WhatsApp diatur di <a class="underline" href="{{ route('admin.pengaturan') }}">Pengaturan</a>.</p>
            @foreach (\App\Models\StoreSetting::SOCIALS as $key => $label)
                <x-admin.field :name="'socials.'.$key" :label="'Tautan '.$label" wire:key="social-{{ $key }}">
                    <input id="socials.{{ $key }}" type="url" wire:model="socials.{{ $key }}" class="admin-input" placeholder="https://">
                </x-admin.field>
            @endforeach
        </x-admin.card>

        <x-admin.card title="Pengiriman">
            <x-admin.field name="fields.shipping_couriers" label="Ekspedisi">
                <input id="fields.shipping_couriers" wire:model="fields.shipping_couriers" class="admin-input" maxlength="255" placeholder="mis. JNE, J&T, SiCepat">
            </x-admin.field>
            <x-admin.field name="fields.shipping_info" label="Jadwal kirim & catatan">
                <textarea id="fields.shipping_info" wire:model="fields.shipping_info" class="admin-input" rows="3"></textarea>
            </x-admin.field>
        </x-admin.card>

        <button class="admin-button admin-button-primary justify-self-start" wire:loading.attr="disabled" wire:target="save, cover, aboutPhoto">Simpan profil</button>
    </form>
</div>

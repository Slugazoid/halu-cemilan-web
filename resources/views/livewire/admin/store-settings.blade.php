<div>
    <x-admin.card>
        <form wire:submit="save" class="grid max-w-2xl gap-4">
            @php
                $labels = [
                    'primary_color' => 'Warna utama', 'accent_color' => 'Warna aksen', 'font' => 'Font', 'theme' => 'Tema',
                    'whatsapp_number' => 'Nomor WhatsApp pesanan',
                    'order_code_prefix' => 'Awalan kode pesanan (2–3 huruf kapital)',
                    'message_greeting' => 'Salam pembuka WhatsApp', 'message_closing' => 'Salam penutup WhatsApp',
                    'privacy_policy' => 'Kebijakan Privasi', 'terms' => 'Syarat & Ketentuan',
                ];
            @endphp
            @if ($section === 'tampilan')
                <p class="text-sm text-muted-foreground">Nama usaha dan tagline diubah di <a class="underline" href="{{ route('admin.profil') }}">Profil toko</a>.</p>
                @foreach (['logo' => ['Logo', $store->logo_url], 'favicon' => ['Favicon (ikon tab browser, sebaiknya persegi)', $store->favicon_url]] as $property => [$label, $url])
                    <x-admin.field :name="$property" :label="$label" wire:key="image-{{ $property }}">
                        <input id="{{ $property }}" type="file" wire:model="{{ $property }}" class="admin-input" accept="image/jpeg,image/png,image/webp">
                        <p class="text-sm text-muted-foreground">JPG, PNG, atau WebP, maks. 5 MB.</p>
                        @if ($url)
                            <img src="{{ $url }}" alt="{{ $property }} saat ini" class="max-h-20 justify-self-start rounded-lg border border-border">
                            <button type="button" wire:click="removeImage('{{ $property }}')" wire:confirm="Hapus gambar ini?" class="admin-button justify-self-start text-destructive">Hapus {{ $property }}</button>
                        @endif
                    </x-admin.field>
                @endforeach
            @endif
            @foreach ($fieldNames as $field)
                <x-admin.field :name="'fields.'.$field" :label="$labels[$field]" wire:key="setting-{{ $field }}">
                    @if ($field === 'font')
                        <select id="fields.{{ $field }}" wire:model="fields.{{ $field }}" class="admin-input">
                            @foreach (array_keys(config('theme.fonts')) as $font)
                                <option value="{{ $font }}">{{ $font === 'System' ? 'Bawaan perangkat' : $font }}</option>
                            @endforeach
                        </select>
                    @elseif ($field === 'theme')
                        <select id="fields.{{ $field }}" wire:model="fields.{{ $field }}" class="admin-input">
                            <option value="netral">Netral</option>
                            <option value="hangat">Hangat</option>
                            <option value="kontras">Kontras</option>
                        </select>
                    @elseif (in_array($field, ['privacy_policy', 'terms'], true))
                        <textarea id="fields.{{ $field }}" wire:model="fields.{{ $field }}" class="admin-input" rows="3"></textarea>
                    @elseif (in_array($field, ['primary_color', 'accent_color'], true))
                        <input id="fields.{{ $field }}" wire:model="fields.{{ $field }}" class="admin-input w-28" type="color">
                    @else
                        <input id="fields.{{ $field }}" wire:model="fields.{{ $field }}" class="admin-input"
                            type="{{ $field === 'whatsapp_number' ? 'tel' : 'text' }}">
                    @endif
                </x-admin.field>
            @endforeach
            @if ($section === 'pengaturan')
                <fieldset class="grid gap-4 border-t border-zinc-200 pt-4">
                    <legend class="font-semibold">Teks tombol</legend>
                    <p class="text-sm text-muted-foreground">Kosongkan untuk memakai teks bawaan.</p>
                    @foreach (config('store.button_labels') as $key => $button)
                        <x-admin.field :name="'buttonLabels.'.$key" :label="$button['field']" wire:key="button-{{ $key }}">
                            <input id="buttonLabels.{{ $key }}" wire:model="buttonLabels.{{ $key }}" class="admin-input"
                                type="text" maxlength="40" placeholder="{{ $button['default'] }}">
                        </x-admin.field>
                    @endforeach
                </fieldset>
            @endif
            <button class="admin-button admin-button-primary justify-self-start" wire:loading.attr="disabled" wire:target="save, logo, favicon">Simpan perubahan</button>
        </form>
    </x-admin.card>
</div>

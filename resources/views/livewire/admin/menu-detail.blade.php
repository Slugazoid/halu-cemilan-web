@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
@endphp
<div class="grid gap-5">
    @if (session('status'))
        <x-admin.toast :message="session('status')" />
    @endif

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="grid gap-1">
            <h1 class="text-2xl font-semibold tracking-tight break-words">{{ $menu->name }}</h1>
            <p class="text-sm text-muted-foreground">{{ $menu->category?->name ?? 'Tanpa kategori' }} · ditambahkan {{ $menu->created_at?->timezone(config('app.timezone'))->translatedFormat('j F Y') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($menu->is_visible)
                <a href="{{ route('store.item', $menu->slug) }}" target="_blank" rel="noopener" class="admin-button admin-button-outline">Lihat di situs <x-admin.icon name="external" /></a>
            @endif
            <a href="{{ route('admin.menu.edit', $menu) }}" class="admin-button admin-button-primary">Ubah menu</a>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-[18rem_minmax(0,1fr)] lg:items-start">
        <div class="grid gap-5">
            <div class="overflow-hidden rounded-xl border border-border bg-zinc-50">
                @if ($menu->photo_url)
                    <img src="{{ $menu->photo_url }}" alt="{{ $menu->photo_alt_text }}" class="aspect-square w-full object-cover">
                @else
                    <div class="grid aspect-square place-items-center text-sm text-zinc-400">
                        <span class="grid justify-items-center gap-1"><x-admin.icon name="image" class="size-8" /> Belum ada foto</span>
                    </div>
                @endif
            </div>

            <x-admin.card title="Status">
                @error('featured') <p role="alert" class="text-sm text-destructive">{{ $message }}</p> @enderror
                <div class="grid gap-2">
                    @foreach ([
                        ['toggleVisibility', $menu->is_visible, 'Tampil di situs', 'Tersembunyi', 'Sembunyikan', 'Tampilkan'],
                        ['toggleAvailability', $menu->is_available, 'Tersedia', 'Habis', 'Tandai habis', 'Tandai tersedia'],
                        ['toggleFeatured', $menu->is_featured, '★ Menu unggulan', '☆ Bukan unggulan', 'Lepas', 'Jadikan unggulan'],
                    ] as [$action, $on, $onLabel, $offLabel, $offAction, $onAction])
                        <button type="button" wire:click="{{ $action }}({{ $menu->id }})" wire:loading.attr="disabled" aria-pressed="{{ $on ? 'true' : 'false' }}"
                            class="flex min-h-11 cursor-pointer items-center justify-between gap-3 rounded-lg border border-border px-3 text-left text-sm hover:bg-zinc-50 disabled:cursor-wait">
                            <span class="font-medium">{{ $on ? $onLabel : $offLabel }}</span>
                            <span class="text-xs font-semibold text-zinc-600 underline underline-offset-4">{{ $on ? $offAction : $onAction }}</span>
                        </button>
                    @endforeach
                </div>
                <p class="text-xs text-muted-foreground">Menu unggulan terpakai {{ $featuredCount }} dari {{ $maxFeatured }}.</p>
            </x-admin.card>
        </div>

        <div class="grid min-w-0 gap-5">
            <x-admin.card title="Harga dan produk">
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div class="grid gap-0.5">
                        <dt class="text-muted-foreground">Harga</dt>
                        <dd class="text-base font-semibold tabular-nums">
                            @if ($price['savings'] > 0)
                                {{ $rupiah($price['unit_price']) }}
                                <s class="ml-1 text-sm font-normal text-muted-foreground">{{ $rupiah($price['base_price']) }}</s>
                            @else
                                {{ $rupiah($price['base_price']) }}
                            @endif
                        </dd>
                        @if ($discount)
                            <dd class="text-xs text-emerald-700">Diskon aktif: {{ $discount->name }} (hemat {{ $rupiah($price['savings']) }})</dd>
                        @endif
                    </div>
                    <div class="grid gap-0.5">
                        <dt class="text-muted-foreground">Berat bersih</dt>
                        <dd>{{ $menu->weight_grams }} g</dd>
                    </div>
                    <div class="grid gap-0.5">
                        <dt class="text-muted-foreground">Label</dt>
                        <dd>{{ $menu->labels ? implode(', ', $menu->labels) : '—' }}</dd>
                    </div>
                    <div class="grid gap-0.5">
                        <dt class="text-muted-foreground">Masa simpan</dt>
                        <dd>{{ $menu->shelf_life ?: '—' }}</dd>
                    </div>
                    <div class="grid gap-0.5 sm:col-span-2">
                        <dt class="text-muted-foreground">Deskripsi</dt>
                        <dd class="whitespace-pre-line">{{ $menu->description ?: '—' }}</dd>
                    </div>
                    <div class="grid gap-0.5 sm:col-span-2">
                        <dt class="text-muted-foreground">Komposisi</dt>
                        <dd class="whitespace-pre-line">{{ $menu->ingredients ?: '—' }}</dd>
                    </div>
                </dl>
            </x-admin.card>

            <x-admin.card title="Varian / opsi">
                @forelse ($menu->optionGroups as $group)
                    <div class="grid gap-2">
                        <p class="text-sm font-medium">{{ $group->name }} <span class="font-normal text-muted-foreground">· {{ $group->is_required ? 'wajib dipilih' : 'opsional' }}</span></p>
                        <ul class="divide-y divide-zinc-100 rounded-lg border border-border text-sm">
                            @foreach ($group->options as $option)
                                <li class="flex flex-wrap justify-between gap-2 px-3 py-2">
                                    <span>{{ $option->name }}</span>
                                    <span class="text-muted-foreground tabular-nums">
                                        {{ $option->extra_price > 0 ? '+ '.$rupiah($option->extra_price) : 'tanpa tambahan harga' }}{{ $option->extra_weight_grams > 0 ? ' · + '.$option->extra_weight_grams.' g' : '' }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-sm text-muted-foreground">Menu ini tidak punya varian.</p>
                @endforelse
            </x-admin.card>

            <x-admin.card title="Alamat dan SEO">
                <dl class="grid gap-4 text-sm">
                    <div class="grid gap-0.5">
                        <dt class="text-muted-foreground">Alamat halaman</dt>
                        <dd class="break-all">/menu/{{ $menu->slug }}</dd>
                    </div>
                    <div class="grid gap-0.5">
                        <dt class="text-muted-foreground">Judul SEO</dt>
                        <dd>{{ $menu->meta_title ?: 'Bawaan (otomatis)' }}</dd>
                    </div>
                    <div class="grid gap-0.5">
                        <dt class="text-muted-foreground">Deskripsi SEO</dt>
                        <dd>{{ $menu->meta_description ?: 'Bawaan (otomatis)' }}</dd>
                    </div>
                    <div class="grid gap-0.5">
                        <dt class="text-muted-foreground">Teks alternatif foto</dt>
                        <dd>{{ $menu->photo_alt_text }}</dd>
                    </div>
                </dl>
            </x-admin.card>

            <section class="grid gap-3 rounded-xl border border-red-200 p-5 sm:p-6" aria-labelledby="archive-heading">
                <h2 id="archive-heading" class="font-semibold">Arsipkan menu</h2>
                <p class="text-sm text-muted-foreground">
                    Menu hilang dari situs dan daftar admin. Riwayat pesanan tetap aman{{ $orderCount > 0 ? ' ('.$orderCount.' item pesanan memakai menu ini)' : '' }}.
                </p>
                <button type="button" wire:click="archiveItem({{ $menu->id }})" wire:confirm="Arsipkan menu {{ $menu->name }}?" class="admin-button admin-button-outline justify-self-start border-red-200 text-destructive">Arsipkan menu</button>
            </section>
        </div>
    </div>
</div>

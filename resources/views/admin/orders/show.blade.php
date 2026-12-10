@extends('admin.layout')

@section('title', 'Pesanan '.$order->code)
@section('content')
    <div class="grid gap-3">
        <a href="{{ route('admin.pesanan') }}" class="justify-self-start py-2 text-sm underline underline-offset-4">Kembali ke daftar pesanan</a>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Pesanan {{ $order->code }}</h1>
                <p class="text-sm text-muted-foreground">{{ $order->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
            </div>
            @if ($whatsappUrl)
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="admin-button admin-button-primary">Buka chat WhatsApp pelanggan</a>
            @endif
        </div>
    </div>
    @if (session('status'))
        <x-admin.toast :message="session('status')" />
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-2">
        <x-admin.card title="Pelanggan dan pengiriman">
            <dl class="grid gap-3 text-sm">
                <div><dt class="text-muted-foreground">Nama</dt><dd class="break-words">{{ $order->customer_name }}</dd></div>
                <div><dt class="text-muted-foreground">Nomor WhatsApp</dt><dd>{{ $order->customer_phone ?: 'Nomor tidak tersedia' }}</dd></div>
                @php
                    $addressLabels = [
                        'label' => 'Label alamat', 'recipient_name' => 'Penerima', 'recipient_phone' => 'Nomor penerima',
                        'text' => 'Alamat', 'full_address' => 'Alamat lengkap', 'address' => 'Alamat lengkap',
                        'street_address' => 'Alamat lengkap',
                        'province' => 'Provinsi', 'province_name' => 'Provinsi', 'regency' => 'Kota/kabupaten',
                        'regency_name' => 'Kota/kabupaten', 'city' => 'Kota', 'district' => 'Kecamatan',
                        'district_name' => 'Kecamatan', 'village' => 'Kelurahan/desa', 'village_name' => 'Kelurahan/desa',
                        'postal_code' => 'Kode pos', 'landmark' => 'Patokan', 'notes' => 'Catatan kurir',
                    ];
                @endphp
                @foreach ($order->address_snapshot ?? [] as $key => $value)
                    @if (isset($addressLabels[$key]) && is_scalar($value) && filled($value))
                        <div><dt class="text-muted-foreground">{{ $addressLabels[$key] }}</dt><dd class="whitespace-pre-line break-words">{{ $value }}</dd></div>
                    @endif
                @endforeach
                <div><dt class="text-muted-foreground">Total berat</dt><dd>{{ number_format($order->total_weight_grams, 0, ',', '.') }} g</dd></div>
                @if ($order->notes)
                    <div><dt class="text-muted-foreground">Catatan pesanan</dt><dd class="whitespace-pre-line break-words">{{ $order->notes }}</dd></div>
                @endif
            </dl>
            @if ($mapsUrl)
                <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="admin-button admin-button-outline justify-self-start">
                    <x-admin.icon name="external" /> Buka lokasi pengiriman
                </a>
            @endif
        </x-admin.card>
        <x-admin.card title="Status pesanan">
            <p class="text-sm">Status saat ini <strong>{{ $order->status->label() }}</strong></p>
            @if ($order->status_changed_at)
                <p class="text-sm text-muted-foreground">Diubah {{ $order->status_changed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
            @endif
            <form action="{{ route('admin.pesanan.update', $order->code) }}" method="post" class="grid gap-3">
                @csrf
                @method('PUT')
                <x-admin.field name="status" label="Status baru">
                    <select id="status" name="status" class="admin-input">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $order->status->value) === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <button class="admin-button admin-button-primary justify-self-start">Simpan status</button>
            </form>
        </x-admin.card>
    </div>

    <x-admin.card title="Rincian pesanan">
        <ul class="grid divide-y divide-border">
            @foreach ($order->items as $item)
                <li class="grid gap-2 py-3 sm:grid-cols-[1fr_auto]">
                    <div class="grid gap-1">
                        <p class="break-words font-semibold">{{ $item->name }} × {{ $item->quantity }}</p>
                        @foreach ($item->options ?? [] as $option)
                            <p class="text-sm text-muted-foreground">{{ $option['group'] ?? '' }} {{ $option['name'] ?? '' }}</p>
                        @endforeach
                        <p class="text-sm text-muted-foreground">{{ \App\Support\Rupiah::format($item->unit_price + $item->options_extra) }} per item</p>
                        @if ($item->notes) <p class="break-words text-sm">Catatan {{ $item->notes }}</p> @endif
                    </div>
                    <p class="text-sm font-semibold">{{ \App\Support\Rupiah::format($item->line_total) }}</p>
                </li>
            @endforeach
        </ul>
        <dl class="grid gap-2 border-t border-border pt-4 text-sm">
            <div class="flex justify-between gap-4"><dt>Subtotal</dt><dd>{{ \App\Support\Rupiah::format($order->subtotal) }}</dd></div>
            @if ($order->promo_code)
                <div class="flex justify-between gap-4"><dt>Promo {{ $order->promo_code }}</dt><dd>−{{ \App\Support\Rupiah::format($order->promo_discount) }}</dd></div>
            @endif
            <div class="flex justify-between gap-4 font-semibold"><dt>Total estimasi</dt><dd>{{ \App\Support\Rupiah::format($order->total_estimate) }}</dd></div>
        </dl>
        <p class="text-sm text-muted-foreground">Ongkir dan total akhir dikonfirmasi penjual melalui WhatsApp.</p>
    </x-admin.card>
    @if ($history->isNotEmpty())
        <x-admin.card title="Riwayat perubahan status">
            <ul class="grid gap-3 text-sm">
                @foreach ($history as $entry)
                    <li>
                        <p>{{ \App\Enums\OrderStatus::from($entry->properties['from'])->label() }} → {{ \App\Enums\OrderStatus::from($entry->properties['to'])->label() }}</p>
                        <p class="text-muted-foreground">{{ $entry->admin?->name ?? 'Admin dihapus' }} · {{ $entry->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                    </li>
                @endforeach
            </ul>
        </x-admin.card>
    @endif
@endsection

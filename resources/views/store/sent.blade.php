@extends('store.layout')

@section('bare', '1')

@section('content')
    @php
        // Tanpa spasi setelah "Rp" agar sama dengan harga di halaman lain dan Figma (Rp34.799).
        $rupiah = fn (int $amount) => preg_replace('/^(-?)Rp\s+/', '$1Rp', \App\Support\Rupiah::format($amount));
        $address = $order->address_snapshot ?? [];
        $fullAddress = collect([
            $address['street_address'] ?? null,
            isset($address['village']) ? 'Kel. '.$address['village'] : null,
            isset($address['district']) ? 'Kec. '.$address['district'] : null,
            $address['regency'] ?? null,
            trim(($address['province'] ?? '').' '.($address['postal_code'] ?? '')),
        ])->filter()->implode(', ');
        $gross = $order->items->sum(fn ($line) => ($line->base_price + $line->options_extra) * $line->quantity);
        $productDiscount = max(0, $gross - $order->subtotal);
        $saved = $productDiscount + $order->promo_discount;
    @endphp

    {{-- Langkah 3 dari 3 (Figma: "Pesanan siap"). --}}
    <div class="wrap">
        <div class="redirect">
            <ol class="steps" aria-label="Langkah pemesanan" style="width: 100%; padding: 0">
                <li class="done">1. Detail pesanan</li>
                <li class="done">2. Alamat kirim</li>
                <li class="done" aria-current="step">3. Kirim ke WhatsApp</li>
            </ol>
            <span class="done-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="38" height="38"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
            <h1 style="font-size: clamp(36px, 5vw, 52px); color: var(--red)">Pesanan siap!</h1>
            <span class="order-code">{{ $order->code }}</span>
            <p>WhatsApp toko sudah dibuka di tab baru dengan rincian pesananmu. Tinggal tekan <b>kirim</b>.</p>

            @if ($whatsappUrl)
                <a class="btn wa full" href="{{ $whatsappUrl }}" target="_blank" rel="noopener">Buka WhatsApp lagi ↗</a>
                <p style="font-size: 14px">Belum terbuka atau tab-nya tertutup? Tekan tombol hijau di atas. Admin membalas dengan ongkir dan cara bayar.</p>
            @else
                <p class="err">Nomor WhatsApp toko belum diatur. Simpan kode pesananmu dan hubungi toko lewat kontak di halaman Beranda.</p>
            @endif

            <section class="osum" aria-labelledby="osT">
                <h2 id="osT">Rincian pesanan</h2>
                <ul>
                    @foreach ($order->items as $line)
                        <li>
                            <span>
                                <b>{{ $line->name }}</b>
                                <small>
                                    {{ collect($line->options ?? [])->pluck('name')->implode(', ') ?: 'Tanpa varian' }} · {{ $line->quantity }} × {{ $rupiah($line->unit_price + $line->options_extra) }}
                                    @if ($line->notes)<br>Catatan: {{ $line->notes }}@endif
                                </small>
                            </span>
                            <b class="op">{{ $rupiah($line->line_total) }}</b>
                        </li>
                    @endforeach
                </ul>
                <div class="rows">
                    <div class="total"><span>Subtotal ({{ $order->items->sum('quantity') }} item)</span><span>{{ $rupiah($gross) }}</span></div>
                    @if ($productDiscount > 0)
                        <div class="total save"><span>Diskon produk</span><span>−{{ $rupiah($productDiscount) }}</span></div>
                    @endif
                    @if ($order->promo_discount > 0)
                        <div class="total save"><span>Kode {{ $order->promo_code }}</span><span>−{{ $rupiah($order->promo_discount) }}</span></div>
                    @endif
                    <div class="total muted"><span>Ongkir</span><span>Dihitung admin</span></div>
                    <div class="total grand"><b>Total</b><b>{{ $rupiah($order->total_estimate) }}</b></div>
                    @if ($saved > 0)
                        <p class="saved">Kamu hemat {{ $rupiah($saved) }} ✳</p>
                    @endif
                </div>
                <dl>
                    <div><dt>Penerima</dt><dd>{{ $order->customer_name }} · {{ str_starts_with((string) $order->customer_phone, '628') ? \App\Support\PhoneNumber::display($order->customer_phone) : $order->customer_phone }}</dd></div>
                    <div>
                        <dt>Alamat</dt>
                        <dd>
                            {{ $fullAddress }}
                            @if (! empty($address['landmark']))<br>Patokan: {{ $address['landmark'] }}@endif
                            @if (isset($address['latitude'], $address['longitude']))<br>Titik peta ikut dikirim @endif
                        </dd>
                    </div>
                </dl>
            </section>

            @if ($whatsappText)
                <details class="rawmsg">
                    <summary>Lihat isi pesan WhatsApp</summary>
                    <pre class="msg">{{ $whatsappText }}</pre>
                </details>
            @endif

            <ol class="next">
                <li><span><b>Admin cek pesanan</b>Dibalas pada jam buka: {{ $store->openingHoursSummary() }}.</span></li>
                <li><span><b>Kamu bayar</b>Ikuti total dan cara bayar dari admin.</span></li>
                <li><span><b>Pesanan dikirim</b>Nomor resi dikirim lewat WhatsApp.</span></li>
            </ol>
            <a class="text-link" href="{{ route('home') }}">Kembali ke Beranda</a>
        </div>
    </div>
@endsection

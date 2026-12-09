@extends('store.layout')

@section('bare', '1')

@section('content')
    @php
        $rupiah = fn (int $amount) => 'Rp'.number_format($amount, 0, ',', '.');
        $remaining = $endsAt ? max(0, now()->diffInSeconds($endsAt, false)) : null;
        $parts = $remaining === null ? null : [
            'd' => intdiv((int) $remaining, 86400),
            'h' => intdiv((int) $remaining % 86400, 3600),
            'm' => intdiv((int) $remaining % 3600, 60),
            's' => (int) $remaining % 60,
        ];
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    @endphp

    <div class="wrap promo-page">
        <nav class="crumbs" aria-label="Jejak">
            <a href="{{ route('home') }}">Beranda</a><span>›</span><span>Promo</span>
        </nav>

        <section class="promo-hero" aria-labelledby="judul-promo">
            <div>
                <span class="ph-badge">✳ Cuma di website Halu</span>
                <h1 id="judul-promo">Harga <em>spesial</em> buat yang pesan langsung.</h1>
                <p>Promo ini nggak ada di Shopee, Tokopedia, atau TikTok Shop. Pesan dari sini, langsung diproses admin lewat WhatsApp.</p>
            </div>
            @if ($parts)
                <div class="ph-count" @if ($remaining > 0) data-countdown="{{ $endsAt->toIso8601String() }}" @endif>
                    <p data-countdown-title>{{ $remaining > 0 ? 'Promo berakhir dalam' : 'Promo sudah berakhir' }}</p>
                    <div class="ph-boxes" role="timer" aria-live="off">
                        @foreach ([['d', 'hari'], ['h', 'jam'], ['m', 'mnt'], ['s', 'dtk']] as [$key, $label])
                            <span><b data-cd="{{ $key }}">{{ sprintf('%02d', $parts[$key]) }}</b><small>{{ $label }}</small></span>
                        @endforeach
                    </div>
                    <small>Sampai {{ $endsAt->day }} {{ $months[$endsAt->month - 1] }} {{ $endsAt->year }}, {{ $endsAt->format('H.i') }} WIB</small>
                </div>
            @endif
        </section>

        @if ($compare)
            <section class="promo-compare" id="promoCompare" aria-label="Contoh beda harga">
                <div class="cmp-item">
                    <img src="{{ $compare['item']->photo_url ?: asset('halu/img/placeholder.svg') }}" alt="" width="52" height="52">
                    <div><b>{{ $compare['item']->name }}</b><small>Contoh beda harga</small></div>
                </div>
                <div><small>Di marketplace</small><s>{{ $rupiah($compare['was_price']) }}</s></div>
                <div><small>Di website Halu</small><strong>{{ $rupiah($compare['min_price']) }}</strong></div>
                <span class="cmp-save">Hemat {{ $rupiah($compare['was_price'] - $compare['min_price']) }}</span>
            </section>
        @endif

        @if ($cards->isEmpty() && $vouchers->isEmpty())
            <div class="empty" style="margin:40px 0 90px">
                <h3>Belum ada promo saat ini.</h3>
                <p>Pantau terus ya, promo khusus web akan muncul di sini.</p>
                <a class="btn outline" href="{{ route('store.catalog') }}">Lihat semua produk</a>
            </div>
        @endif

        @if ($cards->isNotEmpty())
            <section class="promo-section" aria-labelledby="judul-diskon">
                <h2 id="judul-diskon">Diskon cemilan <small>{{ $cards->count() }} produk</small></h2>
                <div class="products">
                    @foreach ($cards as $i => $card)
                        <x-store.product-card :card="$card" :index="$i" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($vouchers->isNotEmpty())
            <section class="promo-section" aria-labelledby="judul-kode">
                <h2 id="judul-kode">Kode promo <small>pakai di halaman Detail pesanan</small></h2>
                <div class="vouchers">
                    @foreach ($vouchers as $voucher)
                        <div class="voucher">
                            <div class="v-amt"><b>{{ $voucher['amount'] }}</b><small>{{ $voucher['unit'] }}</small></div>
                            <div class="v-body">
                                <strong>{{ $voucher['code'] }}</strong>
                                <span>{{ $voucher['description'] }}</span>
                                @if ($voucher['note'])<em>{{ $voucher['note'] }}</em>@endif
                            </div>
                            <button type="button" class="btn primary" data-voucher-use="{{ $voucher['code'] }}">Pakai</button>
                        </div>
                    @endforeach
                </div>
                <p class="voucher-msg" data-voucher-msg aria-live="polite"></p>
                <p class="promo-note">Syarat: berlaku untuk pesanan lewat website ini saja · 1 kode per pesanan · diskon produk dan kode promo bisa digabung · selama persediaan ada.</p>
            </section>
        @endif
    </div>
@endsection

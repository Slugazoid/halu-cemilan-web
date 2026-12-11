@extends('store.layout')

@section('bare', '1')

@section('content')
    {{-- Langkah 1 dari 3 (Figma: "Detail pesanan"). Isi dirender resources/js/store.js dari keranjang di browser. --}}
    <div class="wrap" data-checkout-root data-cart-page>
        <div class="page-head">
            <nav class="crumbs" aria-label="Jejak">
                <a href="{{ route('home') }}">Beranda</a><span>›</span><span>Detail pesanan</span>
            </nav>
            <h1>Detail <em>pesanan.</em></h1>
            <p>Cek lagi cemilan, varian, dan jumlahnya sebelum isi alamat.</p>
        </div>

        <ol class="steps" aria-label="Langkah pemesanan" style="max-width: 720px; margin: 18px 0 24px; padding: 0">
            <li aria-current="step">1. Detail pesanan</li>
            <li>2. Alamat kirim</li>
            <li>3. Kirim ke WhatsApp</li>
        </ol>

        <p class="mini-status" data-cart-status role="status" aria-live="polite" hidden style="margin: 0 0 16px; border-radius: 10px"></p>

        <div data-cart-empty hidden class="empty">
            <h3>Keranjang masih kosong.</h3>
            <p>Pilih cemilan dulu, ya.</p>
            <a class="btn primary" href="{{ route('store.catalog') }}">Lihat produk</a>
        </div>

        <div class="co" data-cart-wrap>
            <section class="co-card" aria-labelledby="h-items">
                <div class="cart-head">
                    <h2 id="h-items">Isi keranjang</h2>
                    <span data-cart-n></span>
                </div>
                <ul class="lines" data-cart-lines></ul>
                <a class="text-link" href="{{ route('store.catalog') }}" style="align-self: flex-start">+ Tambah cemilan lain</a>
            </section>

            <aside class="co-card co-sum" aria-labelledby="h-sum2">
                <h2 id="h-sum2">Ringkasan</h2>
                <p data-cart-alert role="alert" class="err" hidden></p>
                <div data-cart-rows class="rows"><p class="pc-hint">Menghitung…</p></div>
                <div class="promo-box">
                    <label class="field" for="pcIn"><span>Kode promo <small>(opsional)</small></span></label>
                    <div class="promo-row">
                        <input id="pcIn" data-promo-input autocomplete="off" placeholder="Contoh: HALU10" maxlength="20">
                        <button type="button" class="btn outline" data-promo-apply>Pakai</button>
                    </div>
                    <p class="pc-msg" data-promo-message role="status" aria-live="polite"></p>
                    <div class="pc-list" data-promo-list></div>
                </div>
                <a class="btn primary full" data-cart-next href="{{ route('store.checkout') }}">Lanjut ke alamat kirim →</a>
                <a class="text-link" href="{{ route('store.catalog') }}" style="align-self: center">Lanjut belanja</a>
            </aside>
        </div>
    </div>
@endsection

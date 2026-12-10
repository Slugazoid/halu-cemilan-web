@extends('store.layout')

@section('bare', '1')

@section('content')
    {{-- Langkah 2 dari 3 (Figma: "Alamat kirim"). Pesanan dibuat server saat tombol Kirim Pesanan ditekan. --}}
    <div class="wrap" data-checkout-root>
        <div class="page-head">
            <nav class="crumbs" aria-label="Jejak">
                <a href="{{ route('home') }}">Beranda</a><span>›</span><span>Checkout</span>
            </nav>
            <h1>Checkout <em>pesanan.</em></h1>
        </div>

        <ol class="steps" aria-label="Langkah pemesanan" style="max-width: 720px; margin: 18px 0 24px; padding: 0">
            <li class="done"><a href="{{ route('store.cart') }}">1. Detail pesanan</a></li>
            <li aria-current="step">2. Alamat kirim</li>
            <li>3. Kirim ke WhatsApp</li>
        </ol>

        <div data-checkout-empty hidden class="empty">
            <h3>Keranjang masih kosong.</h3>
            <p>Pilih cemilan dulu, ya.</p>
            <a class="btn primary" href="{{ route('store.catalog') }}">Lihat produk</a>
        </div>

        <form class="co" data-checkout-form novalidate>
            <div>
                <div data-checkout-alert-box></div>

                <section data-checkout-approval role="alertdialog" aria-labelledby="judul-perubahan" hidden class="co-card" style="margin-bottom: 18px">
                    <h2 id="judul-perubahan">Ada perubahan pada pesananmu</h2>
                    <ul data-approval-list style="margin: 0; padding-left: 20px"></ul>
                    <div class="map-actions">
                        <button type="button" data-approval-accept class="btn primary">Setujui perubahan &amp; lanjutkan</button>
                        <button type="button" data-approval-cancel class="btn outline">Periksa lagi</button>
                    </div>
                </section>

                <section class="co-card" aria-labelledby="h-penerima">
                    <h2 id="h-penerima">Data penerima</h2>
                    <div class="grid2">
                        <label class="field" for="fName">Nama penerima
                            <input id="fName" name="customer_name" maxlength="50" autocomplete="name">
                            <span class="err" data-error-for="customer_name" hidden></span>
                        </label>
                        <label class="field" for="fPhone">Nomor WhatsApp
                            <input id="fPhone" name="customer_phone" type="tel" inputmode="tel" maxlength="20" autocomplete="tel" placeholder="081234567890">
                            <span class="err" data-error-for="customer_phone" hidden></span>
                        </label>
                    </div>
                </section>

                <section class="co-card" aria-labelledby="h-alamat">
                    <h2 id="h-alamat">Alamat kirim</h2>
                    <div class="seg" role="group" aria-label="Cara mengisi alamat">
                        <button type="button" data-mode="manual" aria-pressed="true">Isi manual</button>
                        <button type="button" data-mode="peta" aria-pressed="false">Pilih dari peta</button>
                    </div>

                    <div data-map-part hidden>
                        <div class="mapbox" data-pick-map role="application" aria-label="Peta. Klik untuk menandai lokasi rumah">
                            <span class="hint" data-map-hint>Ketuk peta untuk menandai rumahmu</span>
                        </div>
                        <div class="map-actions" style="margin-top: 10px">
                            <button class="btn outline" type="button" data-geo-button>◎ Gunakan lokasi saya</button>
                            <span class="hl-small" style="font-size: 13px; color: var(--muted)">Peta dari OpenStreetMap. Titik yang kamu pilih ikut dikirim ke admin lewat WhatsApp.</span>
                        </div>
                        <p class="pinned" data-pin-info hidden aria-live="polite"></p>
                        <span class="err" data-error-for="pin" hidden></span>
                    </div>

                    <div class="grid2">
                        <label class="field" for="fProv">Provinsi
                            <select id="fProv" name="province_code" autocomplete="address-level1"><option value="">Memuat…</option></select>
                            <span class="err" data-error-for="address.province_code" hidden></span>
                        </label>
                        <label class="field" for="fCity">Kota / kabupaten
                            <select id="fCity" name="regency_code" autocomplete="address-level2" disabled><option value="">Pilih provinsi dulu</option></select>
                            <span class="err" data-error-for="address.regency_code" hidden></span>
                        </label>
                        <label class="field" for="fDist">Kecamatan
                            <select id="fDist" name="district_code" disabled><option value="">Pilih kota dulu</option></select>
                            <span class="err" data-error-for="address.district_code" hidden></span>
                        </label>
                        <label class="field" for="fVillage">Kelurahan / desa
                            <select id="fVillage" name="village_code" disabled><option value="">Pilih kecamatan dulu</option></select>
                            <span class="err" data-error-for="address.village_code" hidden></span>
                        </label>
                        <label class="field wide" for="fManualVillage" data-manual-village hidden>Nama kelurahan / desa
                            <input id="fManualVillage" name="manual_village_name" maxlength="50">
                            <span class="err" data-error-for="address.manual_village_name" hidden></span>
                        </label>
                        <label class="field" for="fPostal"><span>Kode pos <small>(terisi otomatis)</small></span>
                            <input id="fPostal" name="postal_code" inputmode="numeric" maxlength="5" autocomplete="postal-code">
                            <span class="err" data-error-for="address.postal_code" hidden></span>
                        </label>
                        <label class="field wide" for="fAddr">Alamat detail
                            <textarea id="fAddr" name="street_address" rows="3" maxlength="150" autocomplete="street-address" placeholder="Nama jalan, nomor rumah, RT/RW"></textarea>
                            <span class="err" data-error-for="address.street_address" hidden></span>
                        </label>
                        <label class="field wide" for="fMark">Patokan <small>(opsional)</small>
                            <input id="fMark" name="landmark" maxlength="100" placeholder="Contoh: pagar hijau, depan masjid">
                            <span class="err" data-error-for="address.landmark" hidden></span>
                        </label>
                        <label class="field wide" for="fNote">Catatan untuk admin <small>(opsional)</small>
                            <textarea id="fNote" name="notes" rows="2" maxlength="200" placeholder="Contoh: kirim sore hari"></textarea>
                            <span class="err" data-error-for="notes" hidden></span>
                        </label>
                    </div>
                </section>
            </div>

            <aside class="co-card co-sum" aria-labelledby="h-sum">
                <h2 id="h-sum">Ringkasan</h2>
                <div data-checkout-items><p class="pc-hint">Memuat…</p></div>
                <div data-checkout-rows class="rows"></div>
                <p style="font-size: 14px">Pesanan dikirim ke WhatsApp admin Halu. Ongkir dan cara bayar dikonfirmasi di sana sesuai alamatmu.</p>
                <button class="btn primary full" type="submit" data-checkout-submit>Kirim Pesanan</button>
                <a class="text-link" href="{{ route('store.catalog') }}" style="align-self: center">Tambah cemilan lain</a>
            </aside>
        </form>
    </div>
@endsection

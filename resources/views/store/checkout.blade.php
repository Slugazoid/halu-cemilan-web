@extends('store.layout')

@section('content')
    <div data-checkout-root class="grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start">
        <div class="grid gap-6">
            <header class="grid gap-1">
                <h1 class="text-3xl font-semibold tracking-tight">Checkout</h1>
                <p class="text-muted-foreground">Isi data pengiriman. Pesananmu dikirim ke penjual lewat WhatsApp, tanpa perlu akun.</p>
            </header>

            <div data-checkout-empty class="hidden grid justify-items-center gap-3 rounded-2xl border border-border bg-white p-8 text-center">
                <p class="text-lg font-semibold">Keranjangmu masih kosong.</p>
                <a href="{{ route('store.catalog') }}" class="store-btn store-btn-primary">Lihat menu</a>
            </div>

            <p data-checkout-alert role="alert" class="store-error hidden rounded-xl border border-brand/30 bg-white p-3"></p>

            <section data-checkout-approval role="alertdialog" aria-labelledby="judul-perubahan" class="hidden grid gap-3 rounded-2xl border border-accent bg-white p-4">
                <h2 id="judul-perubahan" class="text-lg font-bold">Ada perubahan pada pesananmu</h2>
                <ul data-approval-list class="grid list-disc gap-1 pl-5 text-sm"></ul>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-approval-accept class="store-btn store-btn-primary">Setujui perubahan &amp; lanjutkan</button>
                    <button type="button" data-approval-cancel class="store-btn store-btn-outline">Periksa lagi</button>
                </div>
            </section>

            <form data-checkout-form novalidate class="grid gap-6">
                <fieldset class="grid gap-4 rounded-2xl border border-border bg-white p-4 sm:p-5">
                    <legend class="px-2 text-lg font-bold">Data penerima</legend>
                    <label class="store-label">Nama penerima
                        <input class="store-input" name="customer_name" type="text" maxlength="50" autocomplete="name" required>
                        <span data-error-for="customer_name" class="store-error hidden"></span>
                    </label>
                    <label class="store-label">Nomor WhatsApp
                        <input class="store-input" name="customer_phone" type="tel" inputmode="tel" maxlength="20" autocomplete="tel" placeholder="08xxxxxxxxxx" required>
                        <span data-error-for="customer_phone" class="store-error hidden"></span>
                    </label>
                </fieldset>

                <fieldset class="grid gap-4 rounded-2xl border border-border bg-white p-4 sm:p-5">
                    <legend class="px-2 text-lg font-bold">Alamat pengiriman</legend>
                    <label class="store-label">Provinsi
                        <select class="store-input" name="province_code" required><option value="">Memuat…</option></select>
                        <span data-error-for="address.province_code" class="store-error hidden"></span>
                    </label>
                    <label class="store-label">Kota/Kabupaten
                        <select class="store-input" name="regency_code" required disabled><option value="">Pilih…</option></select>
                        <span data-error-for="address.regency_code" class="store-error hidden"></span>
                    </label>
                    <label class="store-label">Kecamatan
                        <select class="store-input" name="district_code" required disabled><option value="">Pilih…</option></select>
                        <span data-error-for="address.district_code" class="store-error hidden"></span>
                    </label>
                    <label class="store-label">Kelurahan/Desa
                        <select class="store-input" name="village_code" required disabled><option value="">Pilih…</option></select>
                        <span data-error-for="address.village_code" class="store-error hidden"></span>
                    </label>
                    <label data-manual-village class="store-label hidden">Nama kelurahan/desa
                        <input class="store-input" name="manual_village_name" type="text" maxlength="50">
                        <span data-error-for="address.manual_village_name" class="store-error hidden"></span>
                    </label>
                    <label class="store-label">Kode pos
                        <input class="store-input" name="postal_code" type="text" inputmode="numeric" maxlength="5" pattern="[0-9]{5}" autocomplete="postal-code" required>
                        <span data-error-for="address.postal_code" class="store-error hidden"></span>
                    </label>
                    <label class="store-label">Alamat lengkap
                        <textarea class="store-input" name="street_address" rows="3" maxlength="150" autocomplete="street-address" placeholder="Nama jalan, nomor rumah, RT/RW" required></textarea>
                        <span data-error-for="address.street_address" class="store-error hidden"></span>
                    </label>
                    <label class="store-label">Patokan <span class="font-normal text-muted-foreground">(opsional)</span>
                        <input class="store-input" name="landmark" type="text" maxlength="100">
                        <span data-error-for="address.landmark" class="store-error hidden"></span>
                    </label>
                </fieldset>

                <fieldset class="grid gap-4 rounded-2xl border border-border bg-white p-4 sm:p-5">
                    <legend class="px-2 text-lg font-bold">Promo &amp; catatan</legend>
                    <div class="grid gap-1.5">
                        <label for="promo_code" class="text-sm font-semibold">Kode promo <span class="font-normal text-muted-foreground">(opsional)</span></label>
                        <div class="flex gap-2">
                            <input id="promo_code" class="store-input uppercase" name="promo_code" type="text" maxlength="20" autocomplete="off">
                            <button type="button" data-promo-apply class="store-btn store-btn-outline shrink-0">Pakai</button>
                        </div>
                        <p data-promo-message aria-live="polite" class="text-sm font-semibold"></p>
                        <span data-error-for="promo_code" class="store-error hidden"></span>
                    </div>
                    <label class="store-label">Catatan untuk penjual <span class="font-normal text-muted-foreground">(opsional)</span>
                        <textarea class="store-input" name="notes" rows="2" maxlength="200"></textarea>
                        <span data-error-for="notes" class="store-error hidden"></span>
                    </label>
                </fieldset>

                <button type="submit" data-checkout-submit class="store-btn store-btn-primary min-h-12 text-base">{{ $store->buttonLabel('order_whatsapp') }}</button>
            </form>
        </div>

        <aside class="grid gap-3 rounded-2xl border border-border bg-white p-4 sm:p-5 lg:sticky lg:top-24" aria-labelledby="judul-ringkasan">
            <h2 id="judul-ringkasan" class="text-lg font-bold">Ringkasan pesanan</h2>
            <div data-checkout-summary class="grid gap-3 text-sm"><p class="text-muted-foreground">Memuat…</p></div>
        </aside>
    </div>
@endsection

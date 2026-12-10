@props(['store'])

{{-- Konfigurasi untuk resources/js/store.js. Keranjang disimpan di localStorage "halu_cart" (docs/05-kontrak-checkout.md). --}}
<script>
    window.haluStore = @js([
        'urls' => [
            'menuOptions' => route('store.menu.options', ['menuItem' => '__ID__']),
            'cart' => route('store.cart'),
            'checkout' => route('store.checkout'),
            'review' => route('store.checkout.review'),
            'order' => route('store.checkout.store'),
            'catalog' => route('store.catalog'),
            'provinces' => route('regions.provinces'),
            'regencies' => route('regions.regencies', ['provinceCode' => '00']),
            'districts' => route('regions.districts', ['regencyCode' => '0000']),
            'villages' => route('regions.villages', ['districtCode' => '000000']),
        ],
        'labels' => ['addToCart' => $store->buttonLabel('add_to_cart'), 'order' => $store->buttonLabel('order_whatsapp')],
        'placeholder' => asset('halu/img/placeholder.svg'),
    ]);
</script>

{{-- Keranjang melayang (Figma: "Keranjang melayang"): panel ringkas + tombol mengambang --}}
<div class="mini" data-mini>
    <section class="mini-panel" id="miniPanel" data-cart-panel role="dialog" aria-labelledby="judul-keranjang" tabindex="-1" hidden>
        <span class="mini-timer" data-mini-timer aria-hidden="true"></span>
        <div class="drawer-head">
            <div>
                <span class="eyebrow">Halu.</span>
                <h2 id="judul-keranjang">Keranjang</h2>
            </div>
            <button type="button" class="close static" data-cart-close aria-label="Tutup keranjang">×</button>
        </div>
        <p class="mini-status" data-mini-status role="status" aria-live="polite" hidden></p>
        <div class="cart-items" data-cart-body></div>
        <div class="drawer-foot" data-cart-footer>
            <div class="total"><b>Estimasi total</b><b data-cart-subtotal>Rp0</b></div>
            <p>Ongkir dikonfirmasi admin. Harga katalog bisa berubah sebelum pesanan dikonfirmasi.</p>
            <a class="btn primary full" data-cart-checkout href="{{ route('store.cart') }}">Checkout →</a>
            <button type="button" class="btn full" data-cart-close>Lanjut pilih cemilan</button>
        </div>
    </section>

    <button type="button" class="mini-fab" id="miniFab" data-cart-open data-cart-fab aria-haspopup="dialog" aria-controls="miniPanel" aria-expanded="false" hidden>
        <i>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h2l3 13h11l3-10H6"/><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/></svg>
            <b data-cart-count id="miniCount">0</b>
        </i>
        <span>
            <small data-cart-label>0 item di keranjang</small>
            <strong data-cart-total>Rp0</strong>
        </span>
    </button>
</div>

{{-- Dialog pilih varian (tombol "+" pada kartu) dan dialog detail produk (klik foto/nama kartu). Isinya dirender store.js. --}}
<dialog class="variant-dialog" data-variant-dialog aria-labelledby="judul-varian">
    <button type="button" class="close" data-dialog-close aria-label="Tutup">×</button>
    <form class="variant-body" data-variant-form novalidate></form>
</dialog>

<dialog class="product-dialog" data-detail-dialog aria-labelledby="judul-detail">
    <button type="button" class="close" data-dialog-close aria-label="Tutup">×</button>
    <form class="product-detail" data-detail-form novalidate></form>
</dialog>

@props(['store'])

{{-- Konfigurasi untuk resources/js/store.js. Keranjang disimpan di localStorage "halu_cart" (docs/05-kontrak-checkout.md). --}}
<script>
    window.haluStore = @js([
        'urls' => [
            'menuOptions' => route('store.menu.options', ['menuItem' => '__ID__']),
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
    ]);
</script>

<button type="button" data-cart-open data-cart-fab hidden class="store-btn store-btn-primary fixed right-4 bottom-20 z-20 min-h-12 px-5 shadow-lg" aria-label="Buka keranjang">
    Keranjang · <span data-cart-count>0</span> · <span data-cart-total>Rp 0</span>
</button>

<dialog data-cart-dialog aria-labelledby="judul-keranjang" class="m-auto w-[min(100%-2rem,32rem)] max-h-[90svh] overflow-hidden rounded-3xl border border-border bg-cream p-0 text-foreground shadow-2xl backdrop:bg-black/50">
    <div class="flex max-h-[90svh] flex-col">
        <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4">
            <h2 id="judul-keranjang" class="text-2xl font-bold">Keranjang</h2>
            <button type="button" data-dialog-close class="inline-flex size-11 cursor-pointer items-center justify-center rounded-full text-2xl hover:bg-white" aria-label="Tutup keranjang">×</button>
        </div>
        <div data-cart-body class="grid gap-3 overflow-y-auto px-5 py-4"></div>
        <div data-cart-footer class="grid gap-3 border-t border-border bg-white px-5 py-4">
            <p class="flex items-center justify-between text-lg font-bold"><span>Subtotal</span><span data-cart-subtotal>Rp 0</span></p>
            <p class="text-xs text-muted-foreground">Ongkir ekspedisi dan total akhir dikonfirmasi penjual lewat WhatsApp.</p>
            <a data-cart-checkout href="{{ route('store.checkout') }}" class="store-btn store-btn-primary">Checkout</a>
            <button type="button" data-cart-clear class="min-h-11 cursor-pointer text-sm font-semibold text-muted-foreground underline underline-offset-4">Kosongkan keranjang</button>
        </div>
    </div>
</dialog>

<dialog data-variant-dialog aria-labelledby="judul-varian" class="m-auto w-[min(100%-2rem,28rem)] max-h-[90svh] overflow-hidden rounded-3xl border border-border bg-cream p-0 text-foreground shadow-2xl backdrop:bg-black/50">
    <form data-variant-form method="dialog" class="flex max-h-[90svh] flex-col" novalidate>
        <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4">
            <h2 id="judul-varian" data-variant-title class="text-2xl font-bold">Pilih varian</h2>
            <button type="button" data-dialog-close class="inline-flex size-11 cursor-pointer items-center justify-center rounded-full text-2xl hover:bg-white" aria-label="Tutup">×</button>
        </div>
        <div data-variant-body class="grid gap-4 overflow-y-auto px-5 py-4"></div>
        <div class="grid gap-3 border-t border-border bg-white px-5 py-4">
            <p data-variant-error role="alert" class="hidden text-sm font-semibold text-brand"></p>
            <button type="submit" data-variant-submit class="store-btn store-btn-primary">Tambah ke keranjang</button>
        </div>
    </form>
</dialog>

<div data-toast role="status" aria-live="polite" class="pointer-events-none fixed inset-x-4 bottom-4 z-40 grid justify-items-center"></div>

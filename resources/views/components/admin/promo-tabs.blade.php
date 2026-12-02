@props(['active' => 'discounts'])
<nav aria-label="Diskon dan kode promo" class="mb-5 flex gap-2 border-b border-border pb-3">
    <a href="{{ route('admin.promo') }}" @if($active === 'discounts') aria-current="page" @endif @class(['admin-button', 'admin-button-primary' => $active === 'discounts', 'admin-button-outline' => $active !== 'discounts'])>Diskon menu</a>
    <a href="{{ route('admin.promo-codes.index') }}" @if($active === 'codes') aria-current="page" @endif @class(['admin-button', 'admin-button-primary' => $active === 'codes', 'admin-button-outline' => $active !== 'codes'])>Kode promo</a>
</nav>

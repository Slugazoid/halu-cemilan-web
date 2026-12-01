@props(['price'])

<span
    {{ $attributes->class('inline-flex items-center border border-brand/20 bg-brand/5 px-2.5 py-1 text-xs font-semibold text-brand') }}
>
    <del aria-label="Harga sebelum diskon: Rp {{ number_format($price, 0, ',', '.') }}">Rp {{ number_format($price, 0, ',', '.') }}</del>
</span>

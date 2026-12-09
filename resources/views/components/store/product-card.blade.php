@props(['card', 'index' => 0])

@php
    /** @var \App\Models\MenuItem $item */
    $item = $card['item'];
    $rupiah = fn (int $amount) => 'Rp'.number_format($amount, 0, ',', '.');
    $price = $card['from'] ? 'Mulai '.$rupiah($card['min_price']) : $rupiah($card['min_price']);
    $photo = $item->photo_url ?: asset('halu/img/placeholder.svg');
    $labels = array_values(array_intersect(\App\Models\MenuItem::LABELS, $item->labels ?? []));
@endphp

<article
    @class(['product', 'is-soldout' => ! $item->is_available])
    style="--i:{{ $index }}"
    data-product
    data-cat="{{ $card['category'] }}"
    data-type="{{ $card['type'] }}"
    data-min="{{ $card['min_price'] }}"
    data-max="{{ $card['max_price'] }}"
    data-weights='@json($card['weights'])'
    data-pct="{{ $card['percent'] ?? 0 }}"
    data-promo="{{ $card['has_discount'] ? 1 : 0 }}"
    data-name="{{ mb_strtolower($item->name) }}"
    data-search="{{ $card['search'] }}"
>
    <a class="product-photo sk-img" href="{{ route('store.item', $item->slug) }}" aria-label="Lihat {{ $item->name }}">
        <img src="{{ $photo }}" alt="{{ $item->photo_alt_text }}" loading="lazy">
        @if ($card['has_discount'])
            <span class="ribbon promo">{{ $card['percent'] ? '−'.$card['percent'].'%' : ($card['badge'] ?: 'Promo') }}</span>
        @elseif ($card['type'] === 'bundling')
            <span class="ribbon">Bundling</span>
        @endif
    </a>
    <div class="product-body">
        <span class="product-tag">{{ $card['category'] }}</span>
        <h3><a href="{{ route('store.item', $item->slug) }}">{{ $item->name }}</a></h3>
        <p>{{ $item->description }}</p>
        <div class="wtags">
            @unless ($item->is_available)<span>Habis</span>@endunless
            @foreach ($labels as $label)<span>{{ $label }}</span>@endforeach
            @foreach ($card['weights'] as $weight)<span>{{ $weight }}</span>@endforeach
            @if ($card['flavor_count'] > 1)<span>{{ $card['flavor_count'] }} rasa</span>@endif
        </div>
        <div class="product-bottom">
            <span class="price">{{ $price }}@if ($card['was_price'])<s class="was">{{ $rupiah($card['was_price']) }}</s>@endif</span>
            @if ($item->is_available)
                <button
                    type="button"
                    class="add"
                    data-add-to-cart
                    data-menu-id="{{ $item->id }}"
                    data-menu-slug="{{ $item->slug }}"
                    data-menu-name="{{ $item->name }}"
                    data-menu-price="{{ $card['unit_price'] }}"
                    data-menu-base="{{ $item->price }}"
                    data-menu-weight="{{ $item->weight_grams }}"
                    data-menu-photo="{{ $item->photo_url ?? '' }}"
                    data-has-options="{{ $card['has_options'] ? '1' : '0' }}"
                    aria-label="Tambah {{ $item->name }} ke keranjang"
                    aria-haspopup="dialog"
                >+</button>
            @else
                <button type="button" class="add" disabled aria-label="{{ $item->name }} sedang habis">+</button>
            @endif
        </div>
    </div>
</article>

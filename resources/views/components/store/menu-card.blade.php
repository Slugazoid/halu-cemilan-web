@props([
    'item',
    'discountedPrice' => null,
    'discountBadge' => null,
])

@php
    $labels = array_values(array_intersect(\App\Models\MenuItem::LABELS, $item->labels ?? []));
    if ($discountedPrice === null && $item->is_available) {
        $calculated = app(\App\Services\MenuPricingService::class)->calculate($item)['unit_price'];
        $discountedPrice = $calculated < $item->price ? $calculated : null;
    }
    $finalPrice = $discountedPrice !== null && $discountedPrice < $item->price ? $discountedPrice : $item->price;
    $hasOptions = (bool) ($item->has_options ?? $item->optionGroups()->exists());
@endphp

<li
    data-menu-card
    data-menu-name="{{ mb_strtolower($item->name) }}"
    @class([
        'flex flex-row overflow-hidden rounded-2xl border border-border transition-shadow sm:flex-col',
        'bg-white text-card-foreground hover:shadow-md' => $item->is_available,
        'bg-zinc-100 text-muted-foreground' => ! $item->is_available,
    ])
>
    <a href="{{ route('store.item', $item->slug) }}" class="group my-3 ml-3 block size-24 shrink-0 overflow-hidden rounded-lg bg-zinc-100 focus-visible:outline-2 focus-visible:outline-offset-2 sm:m-0 sm:size-auto sm:w-full sm:rounded-none sm:aspect-4/3">
        @if ($item->photo_url)
            <img
                src="{{ $item->photo_url }}"
                alt="{{ $item->photo_alt_text }}"
                width="400"
                height="300"
                loading="lazy"
                @class([
                    'size-full object-cover transition-transform duration-200 group-hover:scale-105',
                    'opacity-60 grayscale' => ! $item->is_available,
                ])
            >
        @else
            <div @class([
                'grid size-full place-items-center text-2xl font-bold select-none sm:text-3xl',
                'bg-brand text-brand-fg' => $item->is_available,
                'bg-zinc-200 text-zinc-500' => ! $item->is_available,
            ]) aria-hidden="true">{{ mb_strtoupper(mb_substr($item->name, 0, 1)) }}</div>
        @endif
    </a>

    <div class="flex min-w-0 flex-1 flex-col justify-between gap-2 p-3 sm:gap-3 sm:p-4">
        <div class="grid gap-2">
            @if (! $item->is_available || $labels !== [] || $discountBadge)
                <div class="flex flex-wrap gap-1.5">
                    @unless ($item->is_available)
                        <span class="rounded-full border border-zinc-300 bg-zinc-200 px-2.5 py-0.5 text-xs font-medium text-zinc-700">Habis</span>
                    @endunless
                    @foreach ($labels as $label)
                        <span class="rounded-full bg-accent/30 px-2.5 py-0.5 text-xs font-semibold text-foreground">{{ $label }}</span>
                    @endforeach
                    @if ($discountBadge)
                        <span class="rounded-full bg-brand px-2.5 py-0.5 text-xs font-semibold text-brand-fg">{{ $discountBadge }}</span>
                    @endif
                </div>
            @endif

            <a href="{{ route('store.item', $item->slug) }}" class="font-semibold leading-snug break-words hover:underline focus-visible:outline-2 focus-visible:outline-offset-2">
                {{ $item->name }}
            </a>
        </div>

        <div class="flex items-end justify-between gap-2 pt-1">
            <div class="grid gap-0.5">
                @if ($discountedPrice !== null && $discountedPrice < $item->price)
                    <del class="text-xs text-muted-foreground">{{ \App\Support\Rupiah::format($item->price) }}</del>
                    <span class="text-base font-bold text-brand">{{ \App\Support\Rupiah::format($discountedPrice) }}</span>
                @else
                    <span @class(['text-base font-bold', 'text-brand' => $item->is_available])>{{ \App\Support\Rupiah::format($item->price) }}</span>
                @endif
                <span class="text-xs text-muted-foreground">{{ $item->weight_grams }} g</span>
            </div>

            @if ($item->is_available)
                <button
                    type="button"
                    data-add-to-cart
                    data-menu-id="{{ $item->id }}"
                    data-menu-slug="{{ $item->slug }}"
                    data-menu-name="{{ $item->name }}"
                    data-menu-price="{{ $finalPrice }}"
                    data-menu-weight="{{ $item->weight_grams }}"
                    data-menu-photo="{{ $item->photo_url ?? '' }}"
                    data-has-options="{{ $hasOptions ? '1' : '0' }}"
                    class="store-btn store-btn-primary min-w-11 shrink-0 px-3 text-lg"
                    aria-label="Tambah {{ $item->name }} ke keranjang"
                    title="Tambah ke keranjang"
                >+</button>
            @else
                <button
                    type="button"
                    disabled
                    aria-disabled="true"
                    class="store-btn min-w-11 shrink-0 cursor-not-allowed border border-zinc-300 bg-zinc-200 px-3 text-lg text-zinc-500 hover:bg-zinc-200"
                    aria-label="{{ $item->name }} sedang habis"
                    title="Menu sedang habis"
                >+</button>
            @endif
        </div>
    </div>
</li>

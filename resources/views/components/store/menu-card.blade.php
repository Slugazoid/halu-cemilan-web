@props([
    'item',
    'discountedPrice' => null,
    'discountBadge' => null,
])

@php
    if ($discountedPrice === null && $discountBadge === null && $item->relationLoaded('discounts')) {
        $pricing = app(\App\Services\MenuPricingService::class)->cardPricing($item);

        if ($pricing['discount_id'] !== null && $pricing['unit_price'] < $item->price) {
            $discountedPrice = $pricing['unit_price'];
            $discountBadge = $pricing['badge'];
        }
    }

    $labels = array_values(array_intersect(\App\Models\MenuItem::LABELS, $item->labels ?? []));
    $hasDiscount = $discountedPrice !== null && $discountedPrice < $item->price;
    $finalPrice = $hasDiscount ? $discountedPrice : $item->price;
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
    <a href="{{ route('store.item', $item->slug) }}" class="group relative my-3 ml-3 block size-24 shrink-0 overflow-hidden rounded-xl bg-cream focus-visible:outline-2 focus-visible:outline-offset-2 sm:m-0 sm:size-auto sm:w-full sm:rounded-none sm:aspect-4/3">
        @if ($discountBadge)
            <span class="absolute top-1.5 left-1.5 z-10 rounded-full bg-brand px-2 py-0.5 text-[11px] font-bold text-brand-fg shadow-xs sm:top-2.5 sm:left-2.5 sm:px-2.5 sm:py-1 sm:text-xs">{{ $discountBadge }}</span>
        @endif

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
                'grid size-full place-items-center font-heading text-2xl font-bold select-none sm:text-3xl',
                'bg-brand text-brand-fg' => $item->is_available,
                'bg-zinc-200 text-zinc-500' => ! $item->is_available,
            ]) aria-hidden="true">{{ mb_strtoupper(mb_substr($item->name, 0, 1)) }}</div>
        @endif
    </a>

    <div class="flex min-w-0 flex-1 flex-col justify-between gap-2.5 p-3 sm:gap-3 sm:p-4">
        <div class="grid gap-1.5">
            @if ($item->relationLoaded('category') && $item->category)
                <p class="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">{{ $item->category->name }}</p>
            @endif

            <a href="{{ route('store.item', $item->slug) }}" class="font-heading text-base font-bold leading-snug break-words hover:text-brand hover:underline focus-visible:outline-2 focus-visible:outline-offset-2">
                {{ $item->name }}
            </a>

            @if ($item->description)
                <p class="line-clamp-2 text-xs leading-relaxed text-muted-foreground">{{ $item->description }}</p>
            @endif

            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                @unless ($item->is_available)
                    <span class="rounded-full border border-zinc-300 bg-zinc-200 px-2.5 py-0.5 text-xs font-medium text-zinc-700">Habis</span>
                @endunless
                @foreach ($labels as $label)
                    <span class="rounded-full bg-accent/30 px-2.5 py-0.5 text-xs font-semibold text-foreground">{{ $label }}</span>
                @endforeach
                <span class="rounded-full border border-border bg-cream px-2 py-0.5 text-xs text-muted-foreground">{{ $item->weight_grams }} g</span>
            </div>
        </div>

        <div class="flex items-end justify-between gap-2 border-t border-border/60 pt-2.5">
            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                @if ($hasDiscount)
                    <span @class(['text-base font-bold', 'text-brand' => $item->is_available])>{{ \App\Support\Rupiah::format($discountedPrice) }}</span>
                    <del class="text-xs text-muted-foreground">{{ \App\Support\Rupiah::format($item->price) }}</del>
                @else
                    <span @class(['text-base font-bold', 'text-brand' => $item->is_available])>{{ \App\Support\Rupiah::format($item->price) }}</span>
                @endif
            </div>

            @if ($item->is_available)
                <button
                    type="button"
                    data-add-to-cart
                    data-menu-id="{{ $item->id }}"
                    data-menu-slug="{{ $item->slug }}"
                    data-menu-name="{{ $item->name }}"
                    data-menu-price="{{ $finalPrice }}"
                    data-menu-base="{{ $item->price }}"
                    data-menu-weight="{{ $item->weight_grams }}"
                    data-menu-photo="{{ $item->photo_url ?? '' }}"
                    data-has-options="{{ $hasOptions ? '1' : '0' }}"
                    class="store-btn store-btn-primary size-11 shrink-0 p-0 text-lg"
                    aria-label="Tambah {{ $item->name }} ke keranjang"
                    title="Tambah ke keranjang"
                >+</button>
            @else
                <button
                    type="button"
                    disabled
                    aria-disabled="true"
                    class="store-btn size-11 shrink-0 cursor-not-allowed border border-zinc-300 bg-zinc-200 p-0 text-lg text-zinc-500 hover:bg-zinc-200"
                    aria-label="{{ $item->name }} sedang habis"
                    title="Menu sedang habis"
                >+</button>
            @endif
        </div>
    </div>
</li>

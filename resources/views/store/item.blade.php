@extends('store.layout')

@section('bare', '1')

@section('content')
    @php
        $labels = array_values(array_intersect(\App\Models\MenuItem::LABELS, $item->labels ?? []));
        $isSizeGroup = fn (\App\Models\MenuOptionGroup $group): bool => (bool) preg_match('/ukuran|berat/i', $group->name);
        $initialExtraPrice = 0;
        $initialExtraWeight = 0;
        $initialPickedNames = [];

        foreach ($item->optionGroups as $group) {
            $autoOption = null;
            if ($group->is_required && $group->options->count() === 1) {
                $autoOption = $group->options->first();
            } elseif ($group->is_required && $isSizeGroup($group) && $group->options->isNotEmpty()) {
                $autoOption = $group->options->first();
            }

            if ($autoOption) {
                $initialExtraPrice += $autoOption->extra_price;
                $initialExtraWeight += $autoOption->extra_weight_grams;
                if (! $isSizeGroup($group)) {
                    $initialPickedNames[] = $autoOption->name;
                }
            }
        }

        $unitPrice = $item->is_available ? $promo['unit_price'] : $item->price;
        $basePrice = $item->price;
        $hasDiscount = $item->is_available && $unitPrice < $basePrice;
        $initialDisplayPrice = $unitPrice + $initialExtraPrice;
        $initialWasPrice = $hasDiscount ? $basePrice + $initialExtraPrice : null;
        $initialWeightGrams = $item->weight_grams + $initialExtraWeight;
        $initialWeightLabel = \App\Support\MenuCardPresenter::weightLabel($initialWeightGrams);
        $initialSummaryParts = array_merge([$initialWeightLabel], $initialPickedNames);

        $promoLabel = null;
        if ($hasDiscount && $promo['badge']) {
            $promoLabel = 'Promo '.str_replace('-', '−', $promo['badge']);
            if ($promo['ends_at']) {
                $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                $promoLabel .= ' s.d. '.$promo['ends_at']->day.' '.$months[$promo['ends_at']->month - 1];
            }
        }

        $detailPayload = [
            'id' => $item->id,
            'name' => $item->name,
            'slug' => $item->slug,
            'photo_url' => $item->photo_url,
            'base_price' => $basePrice,
            'unit_price' => $unitPrice,
            'weight_grams' => $item->weight_grams,
            'option_groups' => $item->optionGroups->map(fn ($group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'is_required' => $group->is_required,
                'options' => $group->options->map(fn ($option): array => [
                    'id' => $option->id,
                    'name' => $option->name,
                    'extra_price' => $option->extra_price,
                    'extra_weight_grams' => $option->extra_weight_grams,
                ])->all(),
            ])->all(),
        ];

        $addLabel = $store->buttonLabel('add_to_cart');
    @endphp

    <div class="wrap py-6 sm:py-10">
        <nav class="crumbs mb-6" aria-label="Jejak">
            <a href="{{ route('home') }}">Beranda</a>
            <span aria-hidden="true">›</span>
            <a href="{{ route('store.catalog') }}">Produk</a>
            <span aria-hidden="true">›</span>
            <a href="{{ route('store.category', $item->category->slug) }}">{{ $item->category->name }}</a>
            <span aria-hidden="true">›</span>
            <span aria-current="page">{{ $item->name }}</span>
        </nav>

        <article class="grid overflow-hidden rounded-3xl border border-border bg-white shadow-sm lg:grid-cols-2">
            <div class="relative aspect-4/3 overflow-hidden bg-[#f3e6d3] lg:aspect-auto lg:min-h-[440px]">
                @if ($hasDiscount)
                    <span class="ribbon promo">{{ $card['percent'] ? '−'.$card['percent'].'%' : ($card['badge'] ?: 'Promo') }}</span>
                @elseif ($card['type'] === 'bundling')
                    <span class="ribbon">Bundling</span>
                @endif

                @if ($item->photo_url)
                    <img
                        src="{{ $item->photo_url }}"
                        alt="{{ $item->photo_alt_text }}"
                        width="800"
                        height="600"
                        @class(['size-full object-cover', 'opacity-60 grayscale' => ! $item->is_available])
                    >
                @else
                    <div @class([
                        'grid size-full place-items-center font-heading text-6xl font-bold select-none',
                        'bg-brand text-brand-fg' => $item->is_available,
                        'bg-zinc-200 text-zinc-500' => ! $item->is_available,
                    ]) aria-hidden="true">{{ mb_strtoupper(mb_substr($item->name, 0, 1)) }}</div>
                @endif
            </div>

            <div class="flex flex-col gap-4 p-5 sm:p-8">
                <div class="grid gap-2">
                    <a href="{{ route('store.category', $item->category->slug) }}" class="eyebrow w-fit hover:underline">{{ $item->category->name }}</a>
                    <h1 class="text-3xl font-bold leading-tight tracking-tight sm:text-4xl">{{ $item->name }}</h1>

                    @if (! $item->is_available || $labels !== [])
                        <div class="wtags">
                            @unless ($item->is_available)
                                <span class="bg-zinc-200! text-zinc-700!">Habis</span>
                            @endunless
                            @foreach ($labels as $label)
                                <span>{{ $label }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($item->description)
                    <p class="whitespace-pre-line text-muted-foreground">{{ $item->description }}</p>
                @endif

                <div class="grid gap-1.5">
                    <div class="detail-price">
                        <strong data-detail-price>{{ \App\Support\Rupiah::format($initialDisplayPrice) }}</strong>
                        @if ($initialWasPrice)
                            <del class="was" data-detail-was>{{ \App\Support\Rupiah::format($initialWasPrice) }}</del>
                        @endif
                    </div>

                    @if ($promoLabel)
                        <span class="promo-tag vpromo w-fit">{{ $promoLabel }}</span>
                    @endif

                    <p class="vone" data-detail-summary>{{ implode(' · ', $initialSummaryParts) }}</p>
                </div>

                @if ($item->is_available)
                    <form
                        class="grid gap-4"
                        data-item-detail-form
                        data-menu='@json($detailPayload)'
                        data-submit-label="{{ $addLabel }}"
                        novalidate
                    >
                        @foreach ($item->optionGroups as $group)
                            @php
                                $sizeGroup = $isSizeGroup($group);
                                $showFullPrice = $sizeGroup && $group->options->contains(fn ($option) => $option->extra_price > 0);
                            @endphp

                            @if ($group->is_required && $group->options->count() === 1)
                                @php $only = $group->options->first(); @endphp
                                <p class="vone">
                                    <b>{{ $group->name }}:</b> {{ $only->name }}
                                    <input
                                        type="radio"
                                        name="group-{{ $group->id }}"
                                        value="{{ $only->id }}"
                                        checked
                                        hidden
                                        data-option-input
                                    >
                                </p>
                            @else
                                <fieldset
                                    class="vgroup"
                                    data-option-group="{{ $group->id }}"
                                    data-required="{{ $group->is_required ? '1' : '0' }}"
                                >
                                    <legend>
                                        Pilih {{ $sizeGroup ? 'berat' : mb_strtolower($group->name) }}
                                        <span class="ml-1.5 text-xs font-normal text-muted-foreground">{{ $group->is_required ? 'Wajib dipilih' : 'Opsional' }}</span>
                                    </legend>
                                    <div class="vchips">
                                        @unless ($group->is_required)
                                            <label class="vchip">
                                                <input type="radio" name="group-{{ $group->id }}" value="" checked data-option-input>
                                                <span>Tanpa pilihan</span>
                                            </label>
                                        @endunless
                                        @foreach ($group->options as $option)
                                            <label class="vchip">
                                                <input
                                                    type="radio"
                                                    name="group-{{ $group->id }}"
                                                    value="{{ $option->id }}"
                                                    data-option-input
                                                    @checked($group->is_required && $sizeGroup && $loop->first)
                                                >
                                                <span>{{ $option->name }}</span>
                                                @if ($showFullPrice)
                                                    <small data-chip-price="{{ $option->extra_price }}">{{ \App\Support\Rupiah::format($unitPrice + $option->extra_price) }}</small>
                                                @elseif ($option->extra_price > 0)
                                                    <small>+{{ \App\Support\Rupiah::format($option->extra_price) }}</small>
                                                @endif
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endif
                        @endforeach

                        <div class="vnote-field">
                            <label for="detail-note">Catatan untuk admin <span class="vopt">(opsional)</span></label>
                            <input
                                id="detail-note"
                                name="notes"
                                type="text"
                                maxlength="100"
                                autocomplete="off"
                                data-detail-note
                                placeholder="Contoh: dibungkus terpisah, bumbu dipisah"
                            >
                        </div>

                        <p class="err" data-detail-error role="alert" hidden></p>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <div class="stepper" role="group" aria-label="Jumlah item">
                                <button type="button" data-qty-minus aria-label="Kurangi jumlah" disabled>−</button>
                                <output data-detail-qty aria-live="polite">1</output>
                                <button type="button" data-qty-plus aria-label="Tambah jumlah">+</button>
                            </div>
                            <button type="submit" data-detail-submit class="btn primary flex-1">
                                <span data-detail-submit-label>{{ $addLabel }} · {{ \App\Support\Rupiah::format($initialDisplayPrice) }}</span>
                            </button>
                        </div>
                    </form>
                @else
                    <div class="grid gap-2 rounded-2xl border border-border bg-zinc-100 p-4 text-sm text-muted-foreground">
                        <p class="font-semibold text-foreground">Menu ini sedang habis.</p>
                        <p>Silakan pilih cemilan lainnya yang masih tersedia.</p>
                        <button type="button" class="btn mt-1 w-fit" disabled aria-disabled="true">Habis</button>
                    </div>
                @endif

                <dl class="grid gap-3 border-t border-border pt-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="font-bold text-foreground">Berat bersih</dt>
                        <dd class="text-muted-foreground" data-detail-weight>
                            {{ $initialWeightGrams >= 1000 ? $initialWeightLabel.' ('.$initialWeightGrams.' g)' : $initialWeightGrams.' g' }}
                        </dd>
                    </div>
                    @if ($item->shelf_life)
                        <div>
                            <dt class="font-bold text-foreground">Masa simpan</dt>
                            <dd class="text-muted-foreground">{{ $item->shelf_life }}</dd>
                        </div>
                    @endif
                    @if ($item->ingredients)
                        <div class="sm:col-span-2">
                            <dt class="font-bold text-foreground">Komposisi</dt>
                            <dd class="whitespace-pre-line text-muted-foreground">{{ $item->ingredients }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </article>

        @if ($relatedCards->isNotEmpty())
            <section class="mt-12 grid gap-5" aria-labelledby="judul-menu-terkait">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="grid gap-1">
                        <span class="eyebrow">Cemilan lainnya</span>
                        <h2 id="judul-menu-terkait" class="text-2xl font-bold sm:text-3xl">Menu terkait</h2>
                    </div>
                    <a class="btn outline" href="{{ route('store.category', $item->category->slug) }}">Lihat semua {{ $item->category->name }}</a>
                </div>
                <div class="products">
                    @foreach ($relatedCards as $i => $relatedCard)
                        <x-store.product-card :card="$relatedCard" :index="$i" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

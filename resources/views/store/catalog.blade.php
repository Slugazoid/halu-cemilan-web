@extends('store.layout')

@section('bare', '1')

@section('content')
    @php
        $satuan = $cards->where('type', 'satuan')->count();
        $bundling = $cards->where('type', 'bundling')->count();
    @endphp

    <div class="wrap" id="catalog-root" data-initial-cat="{{ $category?->name ?? 'Semua' }}" data-initial-promo="{{ $initialPromo ? '1' : '0' }}" data-initial-q="{{ $search }}">
        <div class="page-head">
            <nav class="crumbs" aria-label="Jejak">
                <a href="{{ route('home') }}">Beranda</a><span>›</span><span>Produk</span>
            </nav>
            <h1>Semua <em>cemilan.</em></h1>
            <p id="pCount">{{ $satuan }} cemilan satuan dan {{ $bundling }} paket bundling dari dapur Halu.</p>
        </div>

        <div class="filters" id="catFilters" role="group" aria-label="Kategori produk" style="margin:18px 0 20px">
            <button type="button" class="filter" data-cat="Semua" aria-pressed="true">Semua <span style="opacity:.7;font-weight:500">{{ $cards->count() }}</span></button>
            @foreach ($categories as $cat)
                <button type="button" class="filter" data-cat="{{ $cat->name }}" aria-pressed="false">{{ $cat->name }} <span style="opacity:.7;font-weight:500">{{ $cat->visible_menu_items_count }}</span></button>
            @endforeach
        </div>

        <div class="shop">
            <aside class="side" aria-label="Filter" id="side"></aside>
            <div>
                <div class="shop-tools">
                    <label class="search" id="cari">
                        <svg viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
                        <input id="searchInput" type="search" placeholder="Cari basreng, makaroni, seblak..." aria-label="Cari produk" value="{{ $search }}">
                    </label>
                    <button type="button" class="btn outline fbtn" id="openSheet" aria-haspopup="dialog">Filter<span id="fN"></span></button>
                    <div class="sorter">
                        <label class="skip" for="sortSel">Urutkan</label>
                        <select id="sortSel">
                            <option value="rek">Urutkan: Rekomendasi</option>
                            <option value="murah">Harga terendah</option>
                            <option value="mahal">Harga tertinggi</option>
                            <option value="diskon">Diskon terbesar</option>
                            <option value="az">Nama A–Z</option>
                        </select>
                    </div>
                </div>
                <div class="active-filters" id="activeFilters" style="justify-content:flex-start"></div>
                <div class="catalog-meta">
                    <span id="resultsCount" aria-live="polite">Menampilkan {{ $cards->count() }} dari {{ $cards->count() }} produk</span>
                    <span>Katalog contoh • harga belum final</span>
                </div>

                <div class="products" id="products">
                    @foreach ($cards as $i => $card)
                        <x-store.product-card :card="$card" :index="$i" />
                    @endforeach
                </div>

                <div class="empty" id="empty" @if ($cards->isNotEmpty()) hidden @endif>
                    <h3>Belum ketemu cemilannya.</h3>
                    <p>Coba kata kunci lain atau hapus beberapa filter.</p>
                    <button type="button" class="btn outline" data-unf="all">Hapus semua filter</button>
                </div>
            </div>
        </div>
    </div>

    <div class="sheet-bg" id="sheetBg" hidden>
        <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="shT">
            <div class="sheet-head">
                <h2 id="shT" tabindex="-1">Filter</h2>
                <button type="button" class="close static" id="closeSheet" aria-label="Tutup filter">×</button>
            </div>
            <div class="sheet-body" id="sheetBody"></div>
            <div class="sheet-foot">
                <button type="button" class="btn outline" id="resetSheet">Atur ulang</button>
                <button type="button" class="btn primary" id="applySheet">Tampilkan</button>
            </div>
        </div>
    </div>
@endsection

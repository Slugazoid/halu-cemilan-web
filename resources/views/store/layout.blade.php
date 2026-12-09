<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php $seo ??= \App\Support\SeoMeta::home($store); @endphp
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($noindex ?? false)
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if ($store->is_published)
        <meta property="og:site_name" content="{{ $store->name }}">
        <meta property="og:title" content="{{ $seo['title'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:type" content="website">
        @if ($store->og_image_url)
            <meta property="og:image" content="{{ $store->og_image_url }}">
        @endif
        @if ($store->gsc_verification)
            <meta name="google-site-verification" content="{{ $store->gsc_verification }}">
        @endif
    @else
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if ($store->favicon_url)
        <link rel="icon" href="{{ $store->favicon_url }}" type="image/webp">
    @endif
    <meta name="theme-color" content="#a12620">
    <link rel="preload" href="/halu/fonts/fraunces-normal-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/halu/fonts/dm-sans-normal-latin.woff2" as="font" type="font/woff2" crossorigin>
    @if (($fontUrl = $store->fontUrl()) && ! str_contains($fontUrl, 'family=DM+Sans'))
        <link rel="stylesheet" href="{{ $fontUrl }}">
    @endif
    <style>{!! $store->themeCss() !!}:root{--sans:var(--store-font);--serif:var(--store-heading-font)}</style>
    @vite(['resources/css/store-halu.css', 'resources/css/app.css', 'resources/js/store.js', 'resources/js/halu.js'])
</head>
<body class="store-theme halu">
    @php
        $topDiscount = \App\Models\Discount::query()->activeAt(now())->where('type', 'percent')->max('value');
        $hasPromo = \App\Models\Discount::query()->activeAt(now())->exists() || \App\Models\PromoCode::query()->where('is_active', true)->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->exists();
        $waNumber = $store->whatsapp_number;
        $waDisplay = $waNumber ? preg_replace('/^62(\d{3})(\d{4})(\d+)$/', '0$1-$2-$3', $waNumber) : null;
        $socials = collect($store->socialLinks())->sortBy(fn ($url, $label) => array_search($label, ['Shopee', 'Tokopedia', 'TikTok', 'Instagram']))->all();
        $hoursText = [];
        foreach ($store->openingHoursByDay() as $day => $time) {
            if (in_array(mb_strtolower((string) $time), ['', 'libur', 'tutup'], true)) {
                continue;
            }
            $last = array_key_last($hoursText);
            if ($last !== null && $hoursText[$last]['time'] === $time) {
                $hoursText[$last]['to'] = $day;
            } else {
                $hoursText[] = ['from' => $day, 'to' => $day, 'time' => $time];
            }
        }
        $hoursText = collect($hoursText)->map(fn ($g) => ($g['from'] === $g['to'] ? $g['from'] : $g['from'].'–'.$g['to']).', '.$g['time'])->implode(' · ');
    @endphp
    <a class="skip" href="#konten">Lewati ke konten</a>

    <div class="announcement">
        @if ($hasPromo)
            <span id="annTxt">✳ Promo khusus web{{ $topDiscount ? ' s.d. −'.$topDiscount.'%' : '' }} <a href="{{ route('store.promo') }}">Lihat →</a></span>
        @else
            <span id="annTxt">✳ &nbsp; Cemilan dari Bandung untuk menemani harimu! &nbsp; ✳</span>
        @endif
    </div>

    <header class="header">
        <div class="nav wrap">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ $store->name ?: 'Halu' }} beranda">
                @if ($store->logo_url)
                    <img src="{{ $store->logo_url }}" alt="{{ $store->name ?: 'Toko' }}" style="height:48px;width:auto;max-width:160px;object-fit:contain">
                @else
                    <span>Halu<span class="spark">✳</span></span><small>Cemilan Instan</small>
                @endif
            </a>
            @if ($store->is_published)
                <nav id="nav" aria-label="Navigasi utama">
                    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
                    <a href="{{ route('store.catalog') }}" @if (request()->routeIs('store.catalog', 'store.category', 'store.item')) aria-current="page" @endif>Produk</a>
                    @if ($hasPromo)
                        <a href="{{ route('store.promo') }}" class="nav-promo" @if (request()->routeIs('store.promo')) aria-current="page" @endif>Promo<span class="hot">Khusus web</span></a>
                    @endif
                    <a href="{{ route('store.about') }}" @if (request()->routeIs('store.about')) aria-current="page" @endif>Tentang Halu</a>
                    <a href="{{ route('home') }}#lokasi">Lokasi</a>
                    <a href="{{ route('home') }}#kontak">Kontak</a>
                    <a href="{{ route('home') }}#faq">FAQ</a>
                </nav>
                <div class="nav-actions">
                    <a class="icon-btn" href="{{ route('store.catalog') }}#cari" id="searchBtn" aria-label="Cari cemilan" style="display:grid;place-items:center">
                        <svg viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
                    </a>
                    <button type="button" data-cart-open class="icon-btn cart-button" id="cartBtn" aria-label="Buka keranjang">
                        <svg viewBox="0 0 24 24"><path d="M3 3h2l3 13h11l3-10H6"/><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/></svg>
                        <span id="cartCount" data-cart-count>0</span>
                    </button>
                    <button type="button" class="icon-btn menu-button" id="menuBtn" aria-expanded="false" aria-controls="nav" aria-label="Buka menu">☰</button>
                </div>
            @endif
        </div>
    </header>

    <main id="konten">
        @yield('hero')
        @hasSection('bare')
            @yield('content')
        @else
            <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:py-14">
                @yield('content')
            </div>
        @endif
    </main>

    @if ($store->is_published)
        <x-store.cart-ui :$store />
    @endif

    <footer class="site-foot">
        <div class="wrap footer">
            <div>
                <a class="brand" href="{{ route('home') }}"><span>Halu<span class="spark">✳</span></span><small>Cemilan Instan</small></a>
                <p>Teman ngemil dari Bandung, Indonesia. Cemilan pedas, gurih, dan renyah untuk setiap suasana.</p>
            </div>
            @if ($store->is_published)
                <div>
                    <b>Jelajahi</b>
                    <a href="{{ route('store.catalog') }}">Semua produk</a>
                    @if ($hasPromo)<a href="{{ route('store.promo') }}">Promo khusus web</a>@endif
                    <a href="{{ route('store.about') }}">Tentang Halu</a>
                    <a href="{{ route('home') }}#lokasi">Lokasi</a>
                    <a href="{{ route('home') }}#faq">FAQ</a>
                </div>
                <div>
                    <b>Temukan kami</b>
                    @forelse ($socials as $label => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener">{{ $label }} ↗</a>
                    @empty
                        <span>Segera hadir</span>
                    @endforelse
                </div>
                <div>
                    <b>Hubungi kami</b>
                    @if ($waNumber)
                        <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener">WhatsApp {{ $waDisplay }}</a>
                    @endif
                    <span>{{ $hoursText ?: 'Senin–Minggu, 09.00–21.00 WIB' }}</span>
                    <span>{{ $store->city ?: 'Bandung' }}, Jawa Barat</span>
                    @if ($store->privacy_policy) <a href="{{ route('store.privacy') }}">Kebijakan Privasi</a> @endif
                    @if ($store->terms) <a href="{{ route('store.terms') }}">Syarat &amp; Ketentuan</a> @endif
                </div>
            @endif
            <div class="footer-bottom">
                <span>© {{ date('Y') }} {{ $store->name ?: 'Halu Cemilan Instan' }}.</span>
                <span>Konsep website • Foto ilustrasi &amp; data produk contoh.</span>
            </div>
        </div>
    </footer>
</body>
</html>

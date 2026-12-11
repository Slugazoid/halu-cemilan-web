@extends('store.layout')

@section('bare', '1')

@section('content')
    @if (! $store->is_published)
        <div class="wrap" style="padding-block:56px">
            <div class="grid gap-5 rounded-3xl border border-border border-t-4 border-t-(--store-accent) bg-white px-5 py-10 sm:px-10 sm:py-16">
                <h1 class="text-4xl font-bold tracking-tight text-brand">Segera hadir</h1>
                @if ($store->tagline) <p class="text-lg text-muted-foreground">{{ $store->tagline }}</p> @endif
                @if ($store->whatsapp_number)
                    <a href="https://wa.me/{{ $store->whatsapp_number }}" class="store-btn store-btn-primary justify-self-start">{{ $store->buttonLabel('contact_whatsapp') }}</a>
                @endif
            </div>
        </div>
    @else
        @php
            $socials = $store->socialLinks();
            $waNumber = $store->whatsapp_number;
            $handle = function (?string $url): ?string {
                $name = $url ? trim((string) parse_url($url, PHP_URL_PATH), '/') : '';

                return $name === '' ? null : (str_starts_with($name, '@') ? $name : '@'.$name);
            };
            $slides = config('halu.hero.slides');
            $hoursText = $store->openingHoursSummary() ?: 'Senin–Minggu, 09.00–21.00 WIB';
            $mapsUrl = $store->maps_url ?: 'https://www.google.com/maps/search/?api=1&query='.urlencode($store->address ?: ($store->city ?: 'Bandung').', Jawa Barat');
            $bundling = $categories->firstWhere('name', \App\Support\MenuCardPresenter::BUNDLING_CATEGORY);
            $story = config('halu.story.text');
        @endphp

        {{-- Hero: 3 slide selebar layar. Teks di kiri, gambar di kanan memudar ke latar. Tombol putar/jeda sengaja tidak ada (geser otomatis berhenti saat kursor di atas hero). --}}
        @php
            $heroLink = function (string $to) use ($categories, $bundling, $waNumber): string {
                if (str_starts_with($to, 'category:')) {
                    $category = $categories->firstWhere('name', substr($to, 9));

                    return $category ? route('store.category', $category->slug) : route('store.catalog');
                }

                return match ($to) {
                    'bundling' => $bundling ? route('store.category', $bundling->slug) : route('store.promo'),
                    'promo' => route('store.promo'),
                    'whatsapp' => $waNumber ? 'https://wa.me/'.$waNumber : '#kontak',
                    'kontak' => '#kontak',
                    default => route('store.catalog'),
                };
            };
        @endphp
        <section class="hero-c" id="heroC" aria-roledescription="carousel" aria-label="Sorotan Halu" data-hero>
            @foreach ($slides as $i => $slide)
                <div class="slide @if ($i === 0) on @endif" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} dari {{ count($slides) }}" data-hero-slide @if ($i > 0) aria-hidden="true" inert @endif>
                    <div class="slide-img">
                        <img src="{{ asset($slide['src']) }}" alt="{{ $slide['alt'] }}" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                    </div>
                    <div class="slide-copy">
                        <div class="eyebrow"><span class="little-dot"></span>{{ $slide['eyebrow'] }}</div>
                        @if ($i === 0)
                            <h1 class="hero-title" id="judul-beranda">{{ $slide['title'] }}<br><em>{{ $slide['em'] }}</em></h1>
                        @else
                            <h2 class="hero-title">{{ $slide['title'] }}<br><em>{{ $slide['em'] }}</em></h2>
                        @endif
                        <div class="stroke" aria-hidden="true"></div>
                        <p>{{ $slide['text'] }}</p>
                        <div class="actions">
                            <a class="btn primary" href="{{ $heroLink($slide['primary']['to']) }}">{{ $slide['primary']['label'] ?? $store->buttonLabel('view_menu') }} <span aria-hidden="true">↗</span></a>
                            <a class="btn outline" href="{{ $heroLink($slide['secondary']['to']) }}">{{ $slide['secondary']['label'] }}</a>
                        </div>
                        <div class="hero-note">✳ {{ $slide['note'] }}</div>
                    </div>
                </div>
            @endforeach
            @if (count($slides) > 1)
                <div class="hero-ctrl">
                    <button type="button" data-hero-prev aria-label="Slide sebelumnya">←</button>
                    <div class="hdots">
                        @foreach ($slides as $i => $slide)
                            <button type="button" data-hero-dot="{{ $i }}" aria-label="Slide {{ $i + 1 }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}"></button>
                        @endforeach
                    </div>
                    <button type="button" data-hero-next aria-label="Slide berikutnya">→</button>
                </div>
            @endif
        </section>

        {{-- Teks berjalan --}}
        {{-- Satu .track berisi barisan kata diulang genap (12x); animasi marquee menggeser -50% lalu mengulang tanpa putus, jadi separuhnya harus lebih lebar dari layar. --}}
        <div class="ticker" aria-hidden="true">
            <div>
                <div class="track">
                    @for ($repeat = 0; $repeat < 12; $repeat++)
                        @foreach (config('halu.ticker') as $word)
                            <span>{{ $word }}</span><b>✳</b>
                        @endforeach
                    @endfor
                </div>
            </div>
        </div>

        {{-- Cerita --}}
        <section class="wrap story" id="tentang" aria-labelledby="judul-cerita">
            <div class="story-art">
                <img src="{{ asset('halu/img/story.webp') }}" alt="Proses menyiapkan cemilan Halu" width="630" height="436" loading="lazy">
                <span class="tape" aria-hidden="true"></span>
            </div>
            <div class="story-copy">
                <p class="eyebrow">KENALAN DENGAN HALU</p>
                <h2 id="judul-cerita">Cemilan Rumahan <em>dari {{ $store->city ?: 'Bandung' }}</em></h2>
                <p>{{ $story }}</p>
                <a class="btn outline" id="storyBtn" href="{{ route('store.about') }}">Cerita Lengkap Halu →</a>
            </div>
            <img class="bandung-art" src="{{ asset('halu/img/bandung.webp') }}" alt="" width="450" height="443" loading="lazy">
        </section>

        {{-- Bukti sosial --}}
        <section class="trust" aria-label="Halu di marketplace">
            <div class="mp-run" aria-hidden="true">
                {{-- Salinan genap (10x): animasi menggeser -50%, jadi separuhnya harus lebih lebar dari layar. Salinan ke-2 dst. disembunyikan saat "kurangi gerakan". --}}
                <div class="mp-track">
                    @for ($copy = 0; $copy < 10; $copy++)
                        <span @class(['mp-logo', 'dup' => $copy > 0])><img src="{{ asset('halu/img/shopee.svg') }}" alt="" style="height:32px" height="32" width="100"></span>
                        <span @class(['mp-logo', 'dup' => $copy > 0])><img src="{{ asset('halu/img/tokopedia.webp') }}" alt="" style="height:28px" height="28" width="136"></span>
                        <span @class(['mp-logo', 'dup' => $copy > 0])><img src="{{ asset('halu/img/tiktok-shop.webp') }}" alt="" style="height:30px" height="30" width="30"><b>TikTok Shop</b></span>
                    @endfor
                </div>
            </div>
            <div class="trust-grid">
                @foreach (config('halu.trust') as $stat)
                    <div class="tstat">
                        @if ($stat['star'] ?? false)<b class="star">★ {{ $stat['value'] }}</b>@else<b>{{ $stat['value'] }}</b>@endif
                        @isset($stat['suffix'])<i>{{ $stat['suffix'] }}</i>@endisset
                        <span>{{ $stat['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Explore Our Snacks --}}
        <section class="section catalog" id="produk" aria-labelledby="judul-produk">
            <div class="wrap">
                <div class="section-head">
                    <h2 id="judul-produk">Explore Our Snacks</h2>
                    <p>Pilih cemilan favorit kamu, dari yang klasik sampai yang paling bikin nagih!</p>
                </div>
                <div class="filters" role="group" aria-label="Kategori produk" style="justify-content:center;margin-bottom:26px">
                    <a class="filter" href="{{ route('store.catalog') }}" aria-current="true">Semua</a>
                    @foreach ($categories as $category)
                        <a class="filter" href="{{ route('store.category', $category->slug) }}">{{ $category->name }}</a>
                    @endforeach
                </div>
                <div class="products">
                    @foreach ($cards as $i => $card)
                        <x-store.product-card :card="$card" :index="$i" />
                    @endforeach
                </div>
                <div style="text-align:center;margin-top:34px">
                    <a class="btn outline" id="allLink" href="{{ route('store.catalog') }}">Lihat Semua Produk →</a>
                </div>
            </div>
        </section>

        {{-- Belanja seenaknya --}}
        <section class="market" id="marketplace" aria-labelledby="judul-market">
            <div class="wrap">
                <div class="section-head">
                    <p class="eyebrow">BELANJA SEENAKNYA</p>
                    <h2 id="judul-market">Halu ada di mana-mana!</h2>
                    <p>Pilih cara belanja yang paling nyaman buat kamu.</p>
                </div>
                <div class="market-grid">
                    <article class="market-item direct">
                        <div class="market-logo">Halu<span>.</span></div>
                        <h3>Website Halu</h3>
                        <p>{{ config('halu.marketplace.direct') }}</p>
                        <a class="btn primary" href="{{ route('store.catalog') }}">Belanja langsung →</a>
                    </article>
                    @foreach ([
                        ['Shopee', 'shopee', 'Toko resmi Halu', 'Buka Shopee ↗', 'shopee'],
                        ['TikTok', 'other', 'Halu di TikTok', 'Buka TikTok ↗', 'tiktok'],
                        ['Tokopedia', 'tokopedia', 'Toko resmi Halu', 'Buka Tokopedia ↗', 'tokopedia'],
                    ] as [$label, $logoClass, $title, $button, $key])
                        <article class="market-item">
                            <div class="market-logo {{ $logoClass }}">{{ $label === 'TikTok' ? '♫ TikTok Shop' : $label }}</div>
                            <h3>{{ $title }}</h3>
                            <p>{{ config('halu.marketplace.'.$key) }}</p>
                            @if ($url = $socials[$label] ?? null)
                                <a class="btn outline" href="{{ $url }}" target="_blank" rel="noopener">{{ $button }}</a>
                            @else
                                <span class="market-pending">Tautan menyusul</span>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Kontak --}}
        <section class="section" id="kontak" aria-labelledby="judul-kontak">
            <div class="wrap">
                <div class="section-head">
                    <p class="eyebrow">NGOBROL SAMA HALU</p>
                    <h2 id="judul-kontak">Ada yang mau ditanya?</h2>
                    <p>Hubungi kami lewat jalur yang paling kamu suka.</p>
                </div>
                <div class="contact-grid">
                    @if ($waNumber)
                        <a class="contact" href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener">
                            <i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 20l1.4-4.2A8 8 0 1 1 8.3 18.7z"/><path d="M9 9c.3 2.4 2.6 4.7 6 6"/></svg></i>
                            <b>WhatsApp</b>
                            <span>{{ $store->whatsappDisplay() }} · balas di jam buka</span>
                            <em>Chat sekarang ↗</em>
                        </a>
                    @endif
                    @if ($url = $socials['Instagram'] ?? null)
                        <a class="contact" href="{{ $url }}" target="_blank" rel="noopener">
                            <i aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".6"/></svg></i>
                            <b>Instagram</b>
                            <span>{{ $handle($url) }} · info produk &amp; promo</span>
                            <em>Ikuti ↗</em>
                        </a>
                    @endif
                    @if ($url = $socials['TikTok'] ?? null)
                        <a class="contact" href="{{ $url }}" target="_blank" rel="noopener">
                            <i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 4v10.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 4c.4 2.4 2 4 4.5 4.2"/></svg></i>
                            <b>TikTok</b>
                            <span>{{ $handle($url) }} · live jualan</span>
                            <em>Tonton ↗</em>
                        </a>
                    @endif
                    @if ($url = $socials['Shopee'] ?? null)
                        <a class="contact" href="{{ $url }}" target="_blank" rel="noopener">
                            <i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6z"/><path d="M9 8V7a3 3 0 0 1 6 0v1"/></svg></i>
                            <b>Chat Shopee</b>
                            <span>Tanya lewat toko resmi Shopee</span>
                            <em>Buka toko ↗</em>
                        </a>
                    @endif
                </div>
            </div>
        </section>

        {{-- Lokasi --}}
        <section class="market loc" id="lokasi" aria-labelledby="judul-lokasi">
            <div class="wrap loc-grid">
                <div class="loc-map">
                    <svg viewBox="0 0 600 340" role="img" aria-label="Ilustrasi peta lokasi dapur Halu"><rect width="600" height="340" fill="#efe2c9"/><path d="M0 300C120 270 160 320 300 290S480 250 600 280V340H0Z" fill="#d6e3c4"/><rect x="460" y="30" width="110" height="70" rx="14" fill="#d6e3c4"/><text x="515" y="70" text-anchor="middle" font-size="12" fill="#5d7a45" font-family="DM Sans,Arial">Taman</text><path d="M60 0C90 80 40 160 110 220S120 320 150 340" stroke="#b9d3e3" stroke-width="14" fill="none"/><line x1="0" y1="120" x2="600" y2="150" stroke="#fff8ed" stroke-width="12" stroke-linecap="round"/><line x1="0" y1="250" x2="600" y2="220" stroke="#fff8ed" stroke-width="12" stroke-linecap="round"/><line x1="150" y1="0" x2="190" y2="340" stroke="#fff8ed" stroke-width="12" stroke-linecap="round"/><line x1="420" y1="0" x2="380" y2="340" stroke="#fff8ed" stroke-width="12" stroke-linecap="round"/><line x1="0" y1="40" x2="600" y2="90" stroke="#fff8ed" stroke-width="12" stroke-linecap="round"/><line x1="280" y1="0" x2="300" y2="340" stroke="#fff8ed" stroke-width="12" stroke-linecap="round"/><line x1="0" y1="120" x2="600" y2="150" stroke="#e5d2b9" stroke-width="1" stroke-dasharray="6 6"/><line x1="0" y1="250" x2="600" y2="220" stroke="#e5d2b9" stroke-width="1" stroke-dasharray="6 6"/><line x1="150" y1="0" x2="190" y2="340" stroke="#e5d2b9" stroke-width="1" stroke-dasharray="6 6"/><line x1="420" y1="0" x2="380" y2="340" stroke="#e5d2b9" stroke-width="1" stroke-dasharray="6 6"/><line x1="0" y1="40" x2="600" y2="90" stroke="#e5d2b9" stroke-width="1" stroke-dasharray="6 6"/><line x1="280" y1="0" x2="300" y2="340" stroke="#e5d2b9" stroke-width="1" stroke-dasharray="6 6"/><g fill="#e7d3b5"><rect x="210" y="160" width="58" height="34" rx="6"/><rect x="320" y="170" width="58" height="34" rx="6"/><rect x="330" y="60" width="58" height="34" rx="6"/><rect x="200" y="60" width="58" height="34" rx="6"/><rect x="460" y="160" width="58" height="34" rx="6"/><rect x="470" y="250" width="58" height="34" rx="6"/><rect x="210" y="265" width="58" height="34" rx="6"/><rect x="330" y="250" width="58" height="34" rx="6"/></g><g transform="translate(300 200)"><g class="pin-drop"><ellipse cx="0" cy="2" rx="12" ry="4" fill="#32241e" opacity=".25"/><path d="M0 0C-14-18-16-26-16-32a16 16 0 0 1 32 0c0 6-2 14-16 32Z" fill="#a12620" stroke="#fff8ed" stroke-width="3"/><circle cx="0" cy="-32" r="6" fill="#f5bd3c"/><g transform="translate(0 -62)"><rect x="-58" y="-16" width="116" height="26" rx="13" fill="#fff8ed" stroke="#a12620"/><text y="2" text-anchor="middle" font-size="13" font-weight="700" fill="#a12620" font-family="DM Sans,Arial">Dapur Halu</text></g></g></g></svg>
                    <p class="map-note">Ilustrasi peta. Titik pasti ada di tombol "Petunjuk arah".</p>
                </div>
                <div class="loc-card">
                    <p class="eyebrow">MAMPIR KE DAPUR HALU</p>
                    <h2 id="judul-lokasi">Lokasi <em>kami.</em></h2>
                    <dl>
                        <div><dt>ALAMAT</dt><dd>{{ $store->address ?: config('halu.address_fallback') }}</dd></div>
                        <div><dt>JAM BUKA</dt><dd>{{ $hoursText }}</dd></div>
                        <div><dt>PENGIRIMAN</dt><dd>{{ config('halu.shipping') }}</dd></div>
                    </dl>
                    <div class="actions">
                        <a class="btn primary" id="mapsLink" href="{{ $mapsUrl }}" target="_blank" rel="noopener">Petunjuk arah ↗</a>
                        @if ($waNumber)
                            <a class="btn outline" id="waLoc" href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener">Tanya lewat WA</a>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- FAQ --}}
        <section class="section" id="faq" aria-labelledby="judul-faq">
            <div class="wrap faq">
                <div>
                    <p class="eyebrow">ADA YANG MAU DITANYAKAN?</p>
                    <h2 id="judul-faq">Yuk, cari <em>tahu.</em></h2>
                    <p>Informasi sebelum memilih cemilan favoritmu.</p>
                    <a class="text-link" href="#kontak">Hubungi Halu →</a>
                </div>
                @if ($faqs->isNotEmpty())
                    <div class="accordion">
                        @foreach ($faqs as $faq)
                            <details>
                                <summary>{{ $faq->question }}</summary>
                                <p>{{ $faq->answer }}</p>
                            </details>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Ajakan akhir --}}
        <section class="final-cta" aria-labelledby="judul-ajakan">
            <div class="wrap">
                <div>
                    <p class="eyebrow">✳ HALU CEMILAN INSTAN</p>
                    <h2 id="judul-ajakan">Jangan cuma dihaluin, <em>cobain!</em></h2>
                </div>
                <div>
                    <p>Siapkan cemilan favoritmu dan bikin hari sedikit lebih seru.</p>
                    <div class="actions" style="margin-top:0">
                        <a class="btn cream" href="{{ route('store.catalog') }}">Pesan di Website →</a>
                        <a class="btn cream" href="#marketplace">Marketplace ↗</a>
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection

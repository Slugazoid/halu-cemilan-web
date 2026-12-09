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
            $slides = array_map(fn (array $slide) => ['src' => asset($slide['src']), 'alt' => $slide['alt']], config('halu.hero.slides'));
            $hoursText = $store->openingHoursSummary() ?: 'Senin–Minggu, 09.00–21.00 WIB';
            $mapsUrl = $store->maps_url ?: 'https://www.google.com/maps/search/?api=1&query='.urlencode($store->address ?: ($store->city ?: 'Bandung').', Jawa Barat');
            $bundling = $categories->firstWhere('name', \App\Support\MenuCardPresenter::BUNDLING_CATEGORY);
            $story = config('halu.story.text');
        @endphp

        {{-- Hero --}}
        <section class="wrap hero" id="heroC" aria-labelledby="judul-beranda">
            <div>
                <p class="eyebrow"><span class="little-dot"></span>{{ config('halu.hero.eyebrow') }}</p>
                <h1 id="judul-beranda">Ngemil dulu, <em>baru lanjut!</em></h1>
                <div class="stroke" aria-hidden="true"></div>
                <p>{{ config('halu.hero.text') }}</p>
                <div class="actions">
                    <a class="btn primary" href="{{ route('store.catalog') }}">{{ $store->buttonLabel('view_menu') }} <span aria-hidden="true">↗</span></a>
                    <a class="btn outline" href="{{ $bundling ? route('store.category', $bundling->slug) : route('store.promo') }}">Lihat Paket Hemat</a>
                </div>
                <p class="hero-note">✳ {{ config('halu.hero.note') }}</p>
            </div>
            <div class="hero-art" data-hero @if (count($slides) > 1) data-hero-slides @endif>
                @foreach ($slides as $i => $slide)
                    <img src="{{ $slide['src'] }}" alt="{{ $slide['alt'] }}" width="800" height="656" @if ($i > 0) hidden @endif data-hero-slide @if ($i === 0) fetchpriority="high" @endif>
                @endforeach
                @if (count($slides) > 1)
                    <div class="hero-ctrl">
                        <button type="button" data-hero-prev aria-label="Gambar sebelumnya">←</button>
                        <button type="button" data-hero-next aria-label="Gambar berikutnya">→</button>
                        <button type="button" data-hero-toggle aria-label="Jeda geser otomatis" aria-pressed="false">❚❚</button>
                    </div>
                @endif
            </div>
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
                    <svg viewBox="0 0 742 460" role="img" aria-label="Ilustrasi peta lokasi dapur Halu">
                        <rect width="742" height="420" fill="#efe2c9"/>
                        <rect x="569" y="37" width="136" height="87" rx="10" fill="#d4e3b8"/>
                        <text x="614" y="86" font-size="13" fill="#5b7a3a" font-family="sans-serif">Taman</text>
                        <g fill="#fffaf3">
                            <rect x="0" y="148" width="742" height="37"/>
                            <rect x="0" y="272" width="742" height="37"/>
                            <rect x="0" y="49" width="742" height="62"/>
                            <rect x="74" y="0" width="111" height="420"/>
                            <rect x="185" y="0" width="49" height="420"/>
                            <rect x="346" y="0" width="25" height="420"/>
                            <rect x="470" y="0" width="49" height="420"/>
                        </g>
                        <g fill="#e6d3b3">
                            <rect x="259" y="198" width="72" height="42" rx="6"/><rect x="396" y="210" width="72" height="42" rx="6"/>
                            <rect x="408" y="74" width="72" height="42" rx="6"/><rect x="247" y="74" width="72" height="42" rx="6"/>
                            <rect x="569" y="198" width="72" height="42" rx="6"/><rect x="581" y="309" width="72" height="42" rx="6"/>
                            <rect x="259" y="328" width="72" height="42" rx="6"/><rect x="408" y="309" width="72" height="42" rx="6"/>
                        </g>
                        <rect x="299" y="151" width="143" height="32" rx="16" fill="#fff" stroke="#d9c2a5"/>
                        <text x="371" y="172" text-anchor="middle" font-size="14" font-weight="700" fill="#a12620" font-family="sans-serif">Dapur Halu</text>
                        <path d="M371 255c-12-14-20-24-20-34a20 20 0 0 1 40 0c0 10-8 20-20 34z" fill="#a12620"/>
                        <circle cx="371" cy="221" r="7" fill="#fffaf3"/>
                        <rect y="420" width="742" height="40" fill="#fffaf3"/>
                        <text x="14" y="445" font-size="12" fill="#765e50" font-family="sans-serif">Ilustrasi peta. Titik pasti ada di tombol "Petunjuk arah".</text>
                    </svg>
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

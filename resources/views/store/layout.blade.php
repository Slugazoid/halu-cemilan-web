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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if ($fontUrl = $store->fontUrl())
        <link rel="stylesheet" href="{{ $fontUrl }}">
    @endif
    <link rel="stylesheet" href="{{ $store->headingFontUrl() }}">
    <style>{!! $store->themeCss() !!}</style>
    @vite(['resources/css/app.css', 'resources/js/store.js'])
</head>
<body @class([
    'store-theme flex min-h-svh flex-col font-sans text-foreground antialiased',
    'bg-cream' => $store->theme === 'netral', 'bg-amber-50/40' => $store->theme === 'hangat',
    'bg-zinc-100' => $store->theme === 'kontras',
])>
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Lewati ke konten</a>

    <header class="sticky top-0 z-30 border-b border-border bg-cream/95 backdrop-blur-xs">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-2">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2 font-heading text-xl font-bold text-brand">
                @if ($store->logo_url)
                    <img src="{{ $store->logo_url }}" alt="{{ $store->name ?: 'Toko' }}" class="h-12 w-auto max-w-40 object-contain">
                @else
                    {{ $store->name ?: 'Toko' }}
                @endif
            </a>

            @if ($store->is_published)
                <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                    @foreach ([['Beranda', route('home'), request()->routeIs('home')], ['Menu', route('store.catalog'), request()->routeIs('store.catalog', 'store.category', 'store.item')], ['Tentang', route('store.about'), request()->routeIs('store.about')]] as [$label, $url, $active])
                        <a href="{{ $url }}" @if ($active) aria-current="page" @endif class="inline-flex min-h-11 items-center border-b-2 border-transparent px-3 text-sm font-semibold hover:text-brand aria-[current=page]:border-brand aria-[current=page]:text-brand">{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-2">
                    <button type="button" data-cart-open class="relative inline-flex size-11 cursor-pointer items-center justify-center rounded-full border border-border bg-white hover:bg-cream focus-visible:outline-2 focus-visible:outline-offset-2" aria-label="Buka keranjang">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 12H7L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                        <span data-cart-count hidden class="absolute -top-1 -right-1 grid min-w-5 place-items-center rounded-full bg-brand px-1 text-xs font-bold text-brand-fg">0</span>
                    </button>
                    @if ($store->whatsapp_number)
                        <a href="https://wa.me/{{ $store->whatsapp_number }}" class="store-btn store-btn-primary hidden sm:inline-flex">{{ $store->buttonLabel('contact_whatsapp') }}</a>
                    @endif
                    <details class="relative md:hidden">
                        <summary class="inline-flex size-11 cursor-pointer list-none items-center justify-center rounded-full border border-border bg-white text-xl [&::-webkit-details-marker]:hidden" aria-label="Buka menu navigasi">☰</summary>
                        <nav class="absolute right-0 mt-2 grid w-56 gap-1 rounded-2xl border border-border bg-white p-2 shadow-lg" aria-label="Navigasi seluler">
                            <a class="inline-flex min-h-11 items-center rounded-lg px-3 font-semibold hover:bg-cream" href="{{ route('home') }}">Beranda</a>
                            <a class="inline-flex min-h-11 items-center rounded-lg px-3 font-semibold hover:bg-cream" href="{{ route('store.catalog') }}">Menu</a>
                            <a class="inline-flex min-h-11 items-center rounded-lg px-3 font-semibold hover:bg-cream" href="{{ route('store.about') }}">Tentang</a>
                            @if ($store->whatsapp_number)
                                <a class="store-btn store-btn-primary mt-1" href="https://wa.me/{{ $store->whatsapp_number }}">{{ $store->buttonLabel('contact_whatsapp') }}</a>
                            @endif
                        </nav>
                    </details>
                </div>
            @endif
        </div>
    </header>

    <main id="konten" class="flex-1">
        @yield('hero')
        <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:py-14">
            @yield('content')
        </div>
    </main>

    @if ($store->is_published)
        <x-store.cart-ui :$store />
    @endif

    @if ($store->is_published && $store->whatsapp_number)
        <a href="https://wa.me/{{ $store->whatsapp_number }}" aria-label="{{ $store->buttonLabel('contact_whatsapp') }}" class="fixed right-4 bottom-4 z-20 inline-flex min-h-12 items-center gap-2 rounded-full bg-[#1f7a4d] px-5 text-sm font-bold text-white shadow-lg hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2">Chat WA</a>
    @endif

    <footer class="bg-ink text-cream">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div class="grid content-start gap-2">
                @if ($store->name) <p class="font-heading text-xl font-bold text-accent">{{ $store->name }}</p> @endif
                @if ($store->tagline) <p class="text-cream/80">{{ $store->tagline }}</p> @endif
                @if ($store->address) <p class="whitespace-pre-line text-cream/80">{{ $store->address }}</p> @endif
                @if ($store->whatsapp_number)
                    <a class="justify-self-start py-2 underline underline-offset-4" href="https://wa.me/{{ $store->whatsapp_number }}">WhatsApp +{{ $store->whatsapp_number }}</a>
                @endif
            </div>
            @if ($store->is_published)
                <nav class="grid content-start gap-1" aria-label="Navigasi footer">
                    <p class="font-bold text-accent">Navigasi</p>
                    <a class="py-1.5 hover:underline" href="{{ route('home') }}">Beranda</a>
                    <a class="py-1.5 hover:underline" href="{{ route('store.about') }}">Tentang</a>
                    <a class="py-1.5 hover:underline" href="{{ route('store.catalog') }}">Menu</a>
                    @if ($store->privacy_policy) <a class="py-1.5 hover:underline" href="{{ route('store.privacy') }}">Kebijakan Privasi</a> @endif
                    @if ($store->terms) <a class="py-1.5 hover:underline" href="{{ route('store.terms') }}">Syarat & Ketentuan</a> @endif
                </nav>
                @if ($socials = $store->socialLinks())
                    <nav class="grid content-start gap-1" aria-label="Sosial media">
                        <p class="font-bold text-accent">Temukan kami</p>
                        @foreach ($socials as $label => $url)
                            <a class="py-1.5 hover:underline" href="{{ $url }}" rel="noopener" target="_blank">{{ $label }}</a>
                        @endforeach
                    </nav>
                @endif
                @if ($hours = $store->openingHoursByDay())
                    <div class="grid content-start gap-1">
                        <p class="font-bold text-accent">Jam buka</p>
                        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-cream/80">
                            @foreach ($hours as $day => $time) <dt>{{ $day }}</dt><dd>{{ $time }}</dd> @endforeach
                        </dl>
                    </div>
                @endif
            @endif
        </div>
    </footer>
</body>
</html>

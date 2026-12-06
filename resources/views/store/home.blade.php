@extends('store.layout')

@php
    $nameWords = preg_split('/\s+/', trim((string) $store->name), -1, PREG_SPLIT_NO_EMPTY);
    $lastWord = count($nameWords) > 1 ? array_pop($nameWords) : null;
    $highlights = collect($store->highlights ?? [])->filter()->values();
    $marqueeWords = $highlights->isNotEmpty() ? $highlights->all() : ['Pedas', 'Gurih', 'Kriuk'];
    if ($store->city) { $marqueeWords[] = 'Camilan '.$store->city; }
@endphp

@if ($store->is_published)
    @section('hero')
        <section class="relative overflow-hidden border-b border-border" aria-labelledby="judul-beranda">
            <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 md:grid-cols-2 md:py-16">
                <div class="grid content-center justify-items-start gap-5">
                    <span class="store-eyebrow">{{ $store->city ? 'Camilan khas '.$store->city : 'Teman ngemil kamu' }}</span>
                    <h1 id="judul-beranda" class="max-w-xl text-5xl leading-[1.05] font-bold tracking-tight text-brand sm:text-6xl lg:text-7xl">
                        {{ implode(' ', $nameWords) }}
                        @if ($lastWord)
                            <em class="underline decoration-accent decoration-4 underline-offset-8">{{ $lastWord }}</em>
                        @endif
                    </h1>
                    @if ($store->tagline) <p class="max-w-md text-lg text-muted-foreground">{{ $store->tagline }}</p> @endif
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('store.catalog') }}" class="store-btn store-btn-primary">{{ $store->buttonLabel('view_menu') }}</a>
                        @if ($store->whatsapp_number)
                            <a href="https://wa.me/{{ $store->whatsapp_number }}" class="store-btn store-btn-outline">{{ $store->buttonLabel('contact_whatsapp') }}</a>
                        @endif
                    </div>
                </div>

                @if ($store->cover_url)
                    <img src="{{ $store->cover_url }}" alt="{{ $store->name }}" width="800" height="600" class="aspect-4/3 w-full rounded-3xl object-cover shadow-xl">
                @else
                    <div class="grid aspect-4/3 w-full content-center gap-1 rounded-3xl bg-brand p-8 font-heading text-4xl font-bold text-brand-fg italic shadow-xl sm:text-5xl" aria-hidden="true">
                        @foreach (array_slice($marqueeWords, 0, 3) as $word)
                            <span @class(['text-accent' => $loop->index === 1])>{{ $word }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <div class="overflow-hidden bg-brand py-3 text-brand-fg" aria-hidden="true">
            <div class="store-marquee flex w-max text-xs font-bold tracking-widest whitespace-nowrap uppercase">
                @for ($half = 0; $half < 2; $half++)
                    @for ($repeat = 0; $repeat < 3; $repeat++)
                        @foreach ($marqueeWords as $word)
                            <span class="px-4">{{ $word }}</span><span class="px-4 text-accent">✳</span>
                        @endforeach
                    @endfor
                @endfor
            </div>
        </div>
    @endsection
@endif

@section('content')
    @if (! $store->is_published)
        <div class="grid gap-5 rounded-3xl border border-border border-t-4 border-t-(--store-accent) bg-white px-5 py-10 sm:px-10 sm:py-16">
            <h1 class="text-4xl font-bold tracking-tight text-brand">Segera hadir</h1>
            @if ($store->tagline) <p class="text-lg text-muted-foreground">{{ $store->tagline }}</p> @endif
            @if ($store->whatsapp_number)
                <a href="https://wa.me/{{ $store->whatsapp_number }}" class="store-btn store-btn-primary justify-self-start">{{ $store->buttonLabel('contact_whatsapp') }}</a>
            @endif
        </div>
    @else
        @if ($featured->isNotEmpty())
            <section class="grid gap-6" aria-labelledby="judul-unggulan">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="grid gap-2">
                        <span class="store-eyebrow">Favorit pelanggan</span>
                        <h2 id="judul-unggulan" class="text-3xl font-bold sm:text-4xl">Menu unggulan</h2>
                    </div>
                    <a href="{{ route('store.catalog') }}" class="store-btn store-btn-outline">{{ $store->buttonLabel('view_menu') }}</a>
                </div>
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($featured as $item)
                        <x-store.menu-card :$item />
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($store->description || $highlights->isNotEmpty() || $store->about_photo_url)
            <section class="mt-14 grid items-center gap-8 md:grid-cols-2" aria-labelledby="judul-tentang">
                @if ($store->about_photo_url)
                    <img src="{{ $store->about_photo_url }}" alt="Tentang {{ $store->name }}" width="800" height="600" loading="lazy" class="aspect-4/3 w-full rounded-3xl object-cover shadow-lg">
                @endif
                <div @class(['grid gap-4', 'md:col-span-2 max-w-2xl' => ! $store->about_photo_url])>
                    <span class="store-eyebrow">Tentang {{ $store->name }}</span>
                    <h2 id="judul-tentang" class="text-3xl font-bold sm:text-4xl">{{ $store->city ? 'Camilan rumahan dari '.$store->city : 'Cerita kami' }}</h2>
                    @if ($store->description) <p class="whitespace-pre-line text-muted-foreground">{{ $store->description }}</p> @endif
                    @if ($highlights->isNotEmpty())
                        <ul class="grid gap-2">
                            @foreach ($highlights as $point)
                                <li class="flex gap-2 font-medium"><span class="text-brand" aria-hidden="true">✳</span>{{ $point }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <a href="{{ route('store.about') }}" class="store-btn store-btn-outline justify-self-start">Cerita lengkap</a>
                </div>
            </section>
        @endif

        @if ($store->address || $store->shipping_info || $store->shipping_couriers)
            <section class="mt-14 grid gap-4 md:grid-cols-3" aria-label="Info toko">
                @if ($store->address)
                    <article class="grid content-start gap-2 rounded-3xl border border-border bg-white p-6">
                        <h2 class="text-xl font-bold">Lokasi</h2>
                        <p class="whitespace-pre-line text-muted-foreground">{{ $store->address }}</p>
                        @if ($store->maps_url) <a class="justify-self-start py-2 font-semibold text-brand underline underline-offset-4" href="{{ $store->maps_url }}">Petunjuk arah</a> @endif
                    </article>
                @endif
                @if ($hours = $store->openingHoursByDay())
                    <article class="grid content-start gap-2 rounded-3xl border border-border bg-white p-6">
                        <h2 class="text-xl font-bold">Jam buka</h2>
                        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-muted-foreground">
                            @foreach ($hours as $day => $time) <dt>{{ $day }}</dt><dd>{{ $time }}</dd> @endforeach
                        </dl>
                    </article>
                @endif
                @if ($store->shipping_info || $store->shipping_couriers)
                    <article class="grid content-start gap-2 rounded-3xl border border-border bg-white p-6">
                        <h2 class="text-xl font-bold">Pengiriman</h2>
                        @if ($store->shipping_couriers) <p class="text-muted-foreground">Ekspedisi: {{ $store->shipping_couriers }}</p> @endif
                        @if ($store->shipping_info) <p class="whitespace-pre-line text-muted-foreground">{{ $store->shipping_info }}</p> @endif
                    </article>
                @endif
            </section>
        @endif

        <section class="mt-14 grid gap-5 rounded-3xl bg-brand px-6 py-10 text-brand-fg sm:px-12 sm:py-14" aria-labelledby="judul-ajakan">
            <h2 id="judul-ajakan" class="max-w-xl text-3xl font-bold sm:text-5xl">Jangan cuma dihaluin, <em class="text-accent">cobain!</em></h2>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('store.catalog') }}" class="store-btn store-btn-light">{{ $store->buttonLabel('view_menu') }}</a>
                @if ($store->whatsapp_number)
                    <a href="https://wa.me/{{ $store->whatsapp_number }}" class="store-btn border border-brand-fg/60 text-brand-fg hover:bg-white/10">{{ $store->buttonLabel('contact_whatsapp') }}</a>
                @endif
            </div>
        </section>
    @endif
@endsection

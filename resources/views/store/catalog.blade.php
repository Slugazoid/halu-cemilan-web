@extends('store.layout')

@section('content')
    <div
        class="grid gap-6"
        data-catalog-root
        data-initial-search="{{ mb_strtolower($search) }}"
        data-base-url="{{ url()->current() }}"
    >
        <nav class="flex flex-wrap items-center gap-1.5 text-sm text-muted-foreground" aria-label="Breadcrumb">
            <a class="hover:text-brand hover:underline underline-offset-4" href="{{ route('home') }}">Beranda</a>
            <span aria-hidden="true">›</span>
            @if ($category)
                <a class="hover:text-brand hover:underline underline-offset-4" href="{{ route('store.catalog') }}">Menu</a>
                <span aria-hidden="true">›</span>
                <span class="font-medium text-foreground">{{ $category->name }}</span>
            @else
                <span class="font-medium text-foreground">Menu</span>
            @endif
        </nav>

        <div class="grid gap-2">
            @unless ($category)
                <span class="store-eyebrow">Katalog produk</span>
                <h1 class="text-4xl font-bold tracking-tight text-brand sm:text-5xl">Semua <em class="underline decoration-accent decoration-4 underline-offset-8">menu.</em></h1>
                @if ($totalMenuCount > 0)
                    <p class="max-w-prose text-sm text-muted-foreground">{{ $totalMenuCount }} pilihan menu dari {{ $categories->count() }} kategori.</p>
                @endif
            @else
                <span class="store-eyebrow">Kategori menu</span>
                <h1 class="text-4xl font-bold tracking-tight text-brand sm:text-5xl">{{ $category->name }}</h1>
                @if ($category->description)
                    <p class="max-w-prose text-sm text-muted-foreground">{{ $category->description }}</p>
                @endif
            @endunless
        </div>

        <x-store.menu-search :$search />

        <x-store.category-nav :$categories :$category :total-count="$totalMenuCount" />

        <div class="grid min-h-[60svh] content-start gap-6">
            <p
                data-search-status
                aria-live="polite"
                @class(['text-sm text-muted-foreground', 'hidden' => $search === '' || $items->isEmpty()])
            >@if ($search !== '' && $items->isNotEmpty())Menampilkan {{ $items->count() }} menu untuk "{{ $search }}".@endif</p>

            @if ($items->isEmpty())
                <div data-catalog-empty class="grid max-w-md justify-items-start gap-3 rounded-2xl border border-border bg-white p-6">
                    <p class="text-muted-foreground">Menu tidak ditemukan.</p>
                    @if ($search !== '')
                        <a class="store-btn store-btn-outline" href="{{ url()->current() }}">Hapus pencarian</a>
                    @elseif ($category)
                        <a class="store-btn store-btn-outline" href="{{ route('store.catalog') }}">Lihat semua menu</a>
                    @endif
                </div>
            @else
                <div data-catalog-empty hidden style="display: none" class="hidden max-w-md justify-items-start gap-3 rounded-2xl border border-border bg-white p-6"></div>

                <div data-catalog-results class="grid gap-8">
                    @foreach ($itemGroups as $categoryItems)
                        @php $sectionCategory = $categoryItems->first()->category; @endphp
                        <section
                            id="kategori-{{ $sectionCategory->slug }}"
                            data-category-section
                            class="grid scroll-mt-36 gap-4"
                        >
                            @unless ($category)
                                <div class="flex items-baseline justify-between gap-2 border-b border-border/70 pb-2">
                                    <h2 class="text-2xl font-bold text-foreground">{{ $sectionCategory->name }}</h2>
                                    <span data-category-count class="text-xs font-medium text-muted-foreground">{{ $categoryItems->count() }} menu</span>
                                </div>
                            @endunless
                            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($categoryItems as $item)
                                    <x-store.menu-card :$item />
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @vite('resources/js/app.js')
@endsection

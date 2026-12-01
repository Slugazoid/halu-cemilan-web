@extends('store.layout')

@section('title', ($category?->name ?? 'Menu').' · '.$store->name)
@section('content')
    <div
        class="grid gap-6"
        data-catalog-root
        data-initial-search="{{ mb_strtolower($search) }}"
        data-base-url="{{ url()->current() }}"
    >
        @if ($category)
            <nav class="text-sm text-muted-foreground" aria-label="Breadcrumb">
                <a class="underline underline-offset-2" href="{{ route('store.catalog') }}">Menu</a> / {{ $category->name }}
            </nav>
        @endif

        <div class="grid gap-2">
            <h1 class="text-3xl font-semibold tracking-tight">{{ $category?->name ?? 'Menu' }}</h1>
            @if ($category?->description)
                <p class="max-w-prose text-sm text-muted-foreground">{{ $category->description }}</p>
            @endif
        </div>

        <x-store.menu-search :$search />

        <x-store.category-nav :$categories :$category />

        <div class="grid min-h-[60svh] content-start gap-6">
            <p
                data-search-status
                aria-live="polite"
                @class(['text-sm text-muted-foreground', 'hidden' => $search === '' || $items->isEmpty()])
            >@if ($search !== '' && $items->isNotEmpty())Menampilkan {{ $items->count() }} menu untuk "{{ $search }}".@endif</p>

            @if ($items->isEmpty())
                <div data-catalog-empty class="grid max-w-md justify-items-start gap-3 rounded-xl border border-border bg-white p-6">
                    <p class="text-muted-foreground">Menu tidak ditemukan.</p>
                    @if ($search !== '')
                        <a class="admin-button admin-button-outline" href="{{ url()->current() }}">Hapus pencarian</a>
                    @elseif ($category)
                        <a class="admin-button admin-button-outline" href="{{ route('store.catalog') }}">Lihat semua menu</a>
                    @endif
                </div>
            @else
                <div data-catalog-empty hidden style="display: none" class="hidden max-w-md justify-items-start gap-3 rounded-xl border border-border bg-white p-6"></div>

                <div data-catalog-results class="grid gap-6">
                    @foreach ($itemGroups as $categoryItems)
                        @php $sectionCategory = $categoryItems->first()->category; @endphp
                        <section
                            id="kategori-{{ $sectionCategory->slug }}"
                            data-category-section
                            class="grid scroll-mt-20 gap-3"
                        >
                            @unless ($category)
                                <div class="flex items-baseline justify-between gap-2">
                                    <h2 class="text-xl font-semibold">{{ $sectionCategory->name }}</h2>
                                    <span data-category-count class="text-xs text-muted-foreground">{{ $categoryItems->count() }} menu</span>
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

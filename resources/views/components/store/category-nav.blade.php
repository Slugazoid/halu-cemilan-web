@props(['categories', 'category' => null])

@if ($categories->isNotEmpty())
    <nav class="sticky top-0 z-10 -mx-4 flex gap-2 overflow-x-auto border-b border-border bg-cream/95 px-4 py-2.5 backdrop-blur-xs [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:mx-0 sm:px-0" aria-label="Kategori menu">
        <a
            href="{{ route('store.catalog') }}"
            @unless ($category) aria-current="page" @endunless
            class="admin-button admin-button-outline shrink-0 rounded-full bg-white aria-[current=page]:border-brand aria-[current=page]:bg-brand aria-[current=page]:text-brand-fg"
        >Semua</a>
        @foreach ($categories as $entry)
            <a
                href="{{ route('store.category', $entry->slug) }}"
                @if ($entry->is($category)) aria-current="page" @endif
                class="admin-button admin-button-outline shrink-0 rounded-full bg-white aria-[current=page]:border-brand aria-[current=page]:bg-brand aria-[current=page]:text-brand-fg"
            >{{ $entry->name }}</a>
        @endforeach
    </nav>
@endif

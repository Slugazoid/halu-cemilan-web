@props(['categories', 'category' => null, 'totalCount' => null])

@if ($categories->isNotEmpty())
    <nav class="sticky top-16 z-20 -mx-4 flex gap-2 overflow-x-auto border-b border-border bg-cream/95 px-4 py-2.5 backdrop-blur-xs [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:mx-0 sm:px-0" aria-label="Kategori menu">
        <a
            href="{{ route('store.catalog') }}"
            @unless ($category) aria-current="page" @endunless
            class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-border bg-white px-4 py-2 text-sm font-semibold text-foreground transition-colors hover:border-brand/50 hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 aria-[current=page]:border-brand aria-[current=page]:bg-brand aria-[current=page]:text-brand-fg"
        >
            <span>Semua</span>
            @if ($totalCount !== null)
                <span class="text-xs opacity-75">{{ $totalCount }}</span>
            @endif
        </a>
        @foreach ($categories as $entry)
            <a
                href="{{ route('store.category', $entry->slug) }}"
                @if ($entry->is($category)) aria-current="page" @endif
                class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-border bg-white px-4 py-2 text-sm font-semibold text-foreground transition-colors hover:border-brand/50 hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 aria-[current=page]:border-brand aria-[current=page]:bg-brand aria-[current=page]:text-brand-fg"
            >
                <span>{{ $entry->name }}</span>
                @if (isset($entry->visible_menu_items_count))
                    <span class="text-xs opacity-75">{{ $entry->visible_menu_items_count }}</span>
                @endif
            </a>
        @endforeach
    </nav>
@endif

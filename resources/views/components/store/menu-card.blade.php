@props(['item'])

<li class="min-w-0">
    <a
        href="{{ route('store.item', $item->slug) }}"
        @class([
            'group grid min-h-11 overflow-hidden border transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand',
            'border-neutral-200 bg-white hover:border-brand' => $item->is_available,
            'border-neutral-200 bg-neutral-100' => ! $item->is_available,
        ])
    >
        <span class="flex min-h-36 flex-col justify-between border-b border-brand/20 bg-brand p-4 text-brand-fg">
            <span class="flex items-start justify-between gap-2">
                <span class="inline-flex bg-accent px-2 py-1 text-[10px] font-extrabold uppercase tracking-wider text-accent-fg">
                    {{ $item->category?->name ?? 'Menu' }}
                </span>
                @unless ($item->is_available)
                    <span class="bg-white/15 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-white">Habis</span>
                @endunless
            </span>
            <span class="grid gap-1">
                <span class="break-words text-lg font-extrabold leading-snug tracking-tight sm:text-xl">{{ $item->name }}</span>
                <span class="text-[11px] uppercase tracking-wider text-white/80">Berat bersih {{ $item->weight_grams }} g</span>
            </span>
        </span>
        <span class="grid content-start gap-2 p-4">
            <span class="font-bold text-base text-foreground">{{ $item->name }}</span>
            @if ($item->description)
                <span class="line-clamp-2 text-sm leading-relaxed text-muted-foreground">{{ $item->description }}</span>
            @endif
            <span class="pt-1 text-lg font-extrabold text-brand">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
            <span class="inline-flex min-h-11 items-center justify-center border border-neutral-300 px-3 text-sm font-bold transition-colors group-hover:border-neutral-900">
                Lihat detail
            </span>
        </span>
    </a>
</li>

@extends('store.layout')

@section('content')
    <article class="mx-auto grid max-w-2xl gap-5 rounded-2xl border border-border bg-white p-5 sm:p-8">
        <header class="grid gap-2 text-center">
            <p class="store-eyebrow mx-auto">Pesanan siap</p>
            <h1 class="text-3xl font-semibold tracking-tight">Kode pesananmu <span class="whitespace-nowrap">{{ $order->code }}</span></h1>
            <p class="text-muted-foreground">Tinggal satu langkah lagi: kirim pesanan ke penjual lewat WhatsApp. Penjual akan menghitung ongkir ekspedisi dan mengonfirmasi total akhir.</p>
        </header>

        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="store-btn store-btn-primary min-h-12 text-base">Kirim lewat WhatsApp</a>

        <section aria-labelledby="judul-isi" class="grid gap-3 border-t border-border pt-4">
            <h2 id="judul-isi" class="text-lg font-bold">Isi pesanan</h2>
            <ul class="grid gap-3 text-sm">
                @foreach ($order->items as $line)
                    <li class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold break-words">{{ $line->name }} ×{{ $line->quantity }}</p>
                            @if (! empty($line->options))
                                <p class="text-muted-foreground">{{ collect($line->options)->pluck('name')->implode(', ') }}</p>
                            @endif
                            @if ($line->notes)<p class="text-muted-foreground">Catatan: {{ $line->notes }}</p>@endif
                        </div>
                        <p class="shrink-0 font-semibold">{{ \App\Support\Rupiah::format($line->line_total) }}</p>
                    </li>
                @endforeach
            </ul>
            <div class="grid gap-1 border-t border-border pt-3 text-sm">
                <p class="flex justify-between"><span>Subtotal</span><span>{{ \App\Support\Rupiah::format($order->subtotal) }}</span></p>
                @if ($order->promo_discount > 0)
                    <p class="flex justify-between text-brand"><span>Potongan promo</span><span>−{{ \App\Support\Rupiah::format($order->promo_discount) }}</span></p>
                @endif
                <p class="flex justify-between text-lg font-bold"><span>Total estimasi</span><span>{{ \App\Support\Rupiah::format($order->total_estimate) }}</span></p>
            </div>
        </section>

        <a href="{{ route('store.catalog') }}" class="store-btn store-btn-outline">Kembali ke menu</a>
    </article>
@endsection

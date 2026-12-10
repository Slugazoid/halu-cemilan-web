@extends('store.layout')

@section('content')
    <article class="grid max-w-prose gap-5">
        <h1 class="text-3xl font-bold tracking-tight text-brand sm:text-4xl">Tentang {{ $store->name }}</h1>
        @if ($store->description) <p class="whitespace-pre-line">{{ $store->description }}</p> @endif
        @if ($store->address || $store->maps_url)
            <section class="grid gap-1">
                <h2 class="font-semibold">Lokasi</h2>
                @if ($store->address) <p class="whitespace-pre-line">{{ $store->address }}</p> @endif
                @if ($store->maps_url) <a class="justify-self-start py-2 underline" href="{{ $store->maps_url }}">Buka peta</a> @endif
            </section>
        @endif
        @if ($hours = $store->openingHoursByDay())
            <section class="grid gap-1">
                <h2 class="font-semibold">Jam buka</h2>
                <dl class="grid grid-cols-[auto_1fr] gap-x-4">
                    @foreach ($hours as $day => $time) <dt>{{ $day }}</dt><dd>{{ $time }}</dd> @endforeach
                </dl>
            </section>
        @endif
        @if ($store->shipping_couriers || $store->shipping_info)
            <section class="grid gap-1">
                <h2 class="font-semibold">Pengiriman</h2>
                @if ($store->shipping_couriers) <p>Ekspedisi: {{ $store->shipping_couriers }}</p> @endif
                @if ($store->shipping_info) <p class="whitespace-pre-line">{{ $store->shipping_info }}</p> @endif
            </section>
        @endif
    </article>
@endsection

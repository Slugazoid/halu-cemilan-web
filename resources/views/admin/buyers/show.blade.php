@extends('admin.layout')

@section('title', 'Pesanan pelanggan')
@section('content')
    <div class="grid gap-4">
        <a href="{{ route('admin.pelanggan') }}" class="justify-self-start text-sm text-zinc-500 hover:text-zinc-900">← Kembali ke daftar pelanggan</a>
        <div class="grid gap-1">
            <h1 class="text-2xl font-semibold tracking-tight">Pesanan pelanggan</h1>
            <p class="break-words font-medium">{{ $buyer->customer_name }}</p>
            <p class="text-sm text-muted-foreground">{{ \App\Support\PhoneNumber::display($buyer->customer_phone) }} · {{ $ordersCount }} pesanan</p>
        </div>
    </div>
    <livewire:admin.orders :buyer-phone="$buyer->customer_phone" />
@endsection

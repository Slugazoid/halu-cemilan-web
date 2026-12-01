@extends('admin.layout')

@section('title', 'Pesanan')
@section('content')
    <div class="grid gap-1">
        <h1 class="text-2xl font-semibold tracking-tight">Pesanan</h1>
        <p class="text-sm text-muted-foreground">Permintaan dari website. Nilai pesanan merupakan estimasi, ongkir dan total akhir dikonfirmasi melalui WhatsApp.</p>
    </div>
    <livewire:admin.orders />
@endsection

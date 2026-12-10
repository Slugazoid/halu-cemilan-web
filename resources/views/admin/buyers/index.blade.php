@extends('admin.layout')

@section('title', 'Pelanggan')
@section('content')
    <div class="grid gap-1">
        <h1 class="text-2xl font-semibold tracking-tight">Pelanggan</h1>
        <p class="text-sm text-muted-foreground">Dikelompokkan berdasarkan nomor WhatsApp dari pesanan.</p>
    </div>
    <livewire:admin.buyers />
@endsection

@extends('admin.layout')
@section('title', isset($promoId) ? 'Ubah kode promo' : 'Tambah kode promo')
@section('content')
    <livewire:admin.promo-codes :promo-id="$promoId ?? null" :show-form="true" />
@endsection

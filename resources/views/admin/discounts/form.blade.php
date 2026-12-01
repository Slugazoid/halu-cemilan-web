@extends('admin.layout')

@section('title', isset($discountId) ? 'Ubah diskon' : 'Tambah diskon')
@section('content')
    <livewire:admin.discounts :discount-id="$discountId ?? null" :show-form="$showForm" />
@endsection

@extends('admin.layout')

@section('title', 'Diskon menu')
@section('content')
    <x-admin.promo-tabs />
    <livewire:admin.discounts />
@endsection

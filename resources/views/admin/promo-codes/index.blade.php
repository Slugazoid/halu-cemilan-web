@extends('admin.layout')
@section('title', 'Kode promo')
@section('content')
    <x-admin.promo-tabs active="codes" />
    <livewire:admin.promo-codes />
@endsection

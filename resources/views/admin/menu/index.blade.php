@extends('admin.layout')

@section('title', 'Menu')
@section('content')
    <x-admin.menu-header title="Daftar menu" description="Semua menu toko. Cari, saring, lalu buka menu untuk melihat detail atau mengubahnya." />
    <livewire:admin.menu-list />
@endsection

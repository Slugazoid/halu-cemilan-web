@extends('admin.layout')

@section('title', 'Kategori menu')
@section('content')
    <x-admin.menu-header title="Kategori menu" description="Kelompok menu di situs, mis. Basreng atau Makaroni. Urutan di sini dipakai di halaman menu publik." />
    <livewire:admin.menu-categories />
@endsection

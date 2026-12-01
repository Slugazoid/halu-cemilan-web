@extends('admin.layout')

@section('title', isset($menuItem) ? 'Ubah menu' : 'Tambah menu')
@section('content')
    <nav aria-label="Lokasi halaman" class="text-sm text-muted-foreground">
        <a href="{{ route('admin.menu') }}" class="underline-offset-4 hover:text-foreground hover:underline">Menu</a>
        @isset($menuItem)
            <span aria-hidden="true">/</span>
            <a href="{{ route('admin.menu.show', $menuItem) }}" class="underline-offset-4 hover:text-foreground hover:underline">{{ $menuItem->name }}</a>
        @endisset
        <span aria-hidden="true">/</span>
        <span class="text-foreground">{{ isset($menuItem) ? 'Ubah' : 'Tambah' }}</span>
    </nav>
    <h1 class="text-2xl font-semibold tracking-tight">{{ isset($menuItem) ? 'Ubah menu' : 'Tambah menu' }}</h1>
    <livewire:admin.menu-form :menu-item-id="$menuItem->id ?? null" :category-id="ctype_digit((string) request('kategori')) ? (int) request('kategori') : null" />
@endsection

@extends('admin.layout')

@section('title', $menuItem->name)
@section('content')
    <nav aria-label="Lokasi halaman" class="text-sm text-muted-foreground">
        <a href="{{ route('admin.menu') }}" class="underline-offset-4 hover:text-foreground hover:underline">Menu</a>
        <span aria-hidden="true">/</span>
        <span class="text-foreground">{{ $menuItem->name }}</span>
    </nav>
    <livewire:admin.menu-detail :menu-item-id="$menuItem->id" />
@endsection

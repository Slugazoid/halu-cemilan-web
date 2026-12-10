@extends('admin.layout')

@section('title', isset($bannerId) ? 'Ubah banner' : 'Tambah banner')
@section('content')
    <livewire:admin.banners :show-form="true" :banner-id="$bannerId ?? null" />
@endsection

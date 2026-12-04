@extends('layouts.admin')

@section('title', 'Edit '.$product->name.' — Admin NEURON SHOP')
@section('heading', 'EDIT PRODUK')
@section('subheading', 'Perbarui spesifikasi, stok, harga, dan galeri produk')

@section('header_actions')
    <a href="{{ route('admin.products.index') }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">← Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.products._form', ['product' => $product])
    </form>
@endsection

@extends('layouts.admin')

@section('title', 'Tambah Produk — Admin NEURON SHOP')
@section('heading', 'TAMBAH PRODUK BARU')
@section('subheading', 'Isi detail produk & unggah gambar untuk dikompresi otomatis')

@section('header_actions')
    <a href="{{ route('admin.products.index') }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">← Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.products._form')
    </form>
@endsection

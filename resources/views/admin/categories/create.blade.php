@extends('layouts.admin')

@section('title', 'Tambah Kategori — Admin NEURON SHOP')
@section('heading', 'TAMBAH KATEGORI')
@section('subheading', 'Buat kategori baru untuk katalog NEURON SHOP')

@section('header_actions')
    <a href="{{ route('admin.categories.index') }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">← Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" class="max-w-2xl comic-panel p-6 rounded-md space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Nama Kategori *</label>
            <input type="text" name="name" value="{{ old('name') }}" required class="comic-input rounded text-sm">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Badge Komik (misal: THOCK!)</label>
                <input type="text" name="badge_text" value="{{ old('badge_text') }}" class="comic-input rounded text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Urutan Tampil</label>
                <input type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" class="comic-input rounded text-sm font-mono">
            </div>
        </div>
        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Deskripsi</label>
            <textarea name="description" rows="3" class="comic-input rounded text-sm">{{ old('description') }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Gambar Kategori (Auto-Kompres)</label>
            <input type="file" name="image" accept="image/*" class="comic-input rounded text-xs py-1.5">
        </div>
        <label class="flex items-center gap-2 text-xs font-extrabold cursor-pointer">
            <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 accent-ink">
            <span>Aktifkan Kategori</span>
        </label>
        <button type="submit" class="comic-btn comic-btn-primary px-6 py-3 rounded text-sm">SIMPAN KATEGORI</button>
    </form>
@endsection

@extends('layouts.admin')

@section('title', 'Edit Kategori — Admin NEURON SHOP')
@section('heading', 'EDIT KATEGORI')
@section('subheading', 'Perbarui detail kategori '.$category->name)

@section('header_actions')
    <a href="{{ route('admin.categories.index') }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">← Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data" class="max-w-2xl comic-panel p-6 rounded-md space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Nama Kategori *</label>
            <input type="text" name="name" value="{{ old('name', $category->name) }}" required class="comic-input rounded text-sm">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Badge Komik</label>
                <input type="text" name="badge_text" value="{{ old('badge_text', $category->badge_text) }}" class="comic-input rounded text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Urutan Tampil</label>
                <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order) }}" min="0" class="comic-input rounded text-sm font-mono">
            </div>
        </div>
        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Deskripsi</label>
            <textarea name="description" rows="3" class="comic-input rounded text-sm">{{ old('description', $category->description) }}</textarea>
        </div>
        @if($category->imageUrl())
            <div class="w-28 h-20 border-2 border-ink rounded overflow-hidden">
                <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" class="w-full h-full object-cover">
            </div>
        @endif
        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Ganti Gambar Kategori (Opsional)</label>
            <input type="file" name="image" accept="image/*" class="comic-input rounded text-xs py-1.5">
        </div>
        <label class="flex items-center gap-2 text-xs font-extrabold cursor-pointer">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active)) class="w-4 h-4 accent-ink">
            <span>Aktifkan Kategori</span>
        </label>
        <button type="submit" class="comic-btn comic-btn-primary px-6 py-3 rounded text-sm">PERBARUI KATEGORI</button>
    </form>
@endsection

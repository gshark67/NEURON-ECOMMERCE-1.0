@extends('layouts.admin')

@section('title', 'Kelola Produk — Admin NEURON SHOP')
@section('heading', 'PRODUK KATALOG')
@section('subheading', 'CRUD produk lengkap dengan kompresi gambar otomatis PHP GD / ImageMagick')

@section('header_actions')
    <a href="{{ route('admin.products.create') }}" class="comic-btn comic-btn-primary px-4 py-2 rounded text-xs">
        + Tambah Produk Baru
    </a>
@endsection

@section('content')
    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.products.index') }}" class="comic-panel-sm p-4 rounded-md grid grid-cols-1 sm:grid-cols-4 gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / SKU..." class="comic-input rounded text-xs">
        <select name="category_id" class="comic-input rounded text-xs">
            <option value="">Semua Kategori</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected((int) request('category_id') === $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="status" class="comic-input rounded text-xs">
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 comic-btn comic-btn-dark py-2 rounded text-xs">Filter</button>
            <a href="{{ route('admin.products.index') }}" class="comic-btn comic-btn-white px-3 py-2 rounded text-xs">Reset</a>
        </div>
    </form>

    {{-- Table --}}
    <div class="comic-panel rounded-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead class="bg-ink text-white uppercase font-mono">
                    <tr>
                        <th class="p-3 text-left">Produk</th>
                        <th class="p-3 text-left">Kategori</th>
                        <th class="p-3 text-right">Harga</th>
                        <th class="p-3 text-center">Stok</th>
                        <th class="p-3 text-center">Status</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-neutral-200 bg-panel">
                    @forelse($products as $product)
                        <tr class="hover:bg-tone/40">
                            <td class="p-3">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-12 h-12 object-cover border-2 border-ink rounded shrink-0">
                                    <div>
                                        <p class="font-extrabold text-sm">{{ $product->name }}</p>
                                        <p class="font-mono text-[11px] text-neutral-600">{{ $product->sku }}
                                            @if($product->is_featured)
                                                • <span class="text-crimson font-bold">UNGGULAN</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="p-3 font-bold">{{ $product->category?->name }}</td>
                            <td class="p-3 text-right font-mono">
                                @if($product->hasDiscount())
                                    <span class="line-through text-neutral-400 block">{{ \App\Models\Product::formatRupiah($product->price) }}</span>
                                @endif
                                <span class="font-black">{{ \App\Models\Product::formatRupiah($product->effectivePrice()) }}</span>
                            </td>
                            <td class="p-3 text-center font-mono font-black">{{ $product->stock }}</td>
                            <td class="p-3 text-center">
                                <span class="comic-badge {{ $product->is_active ? 'bg-emerald-ink' : 'bg-neutral-300' }}">
                                    {{ $product->is_active ? 'AKTIF' : 'DRAFT' }}
                                </span>
                            </td>
                            <td class="p-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="comic-btn comic-btn-primary px-2.5 py-1 rounded text-[11px]">Edit</a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Hapus produk {{ $product->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="comic-btn comic-btn-danger px-2.5 py-1 rounded text-[11px]">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center font-bold text-neutral-500">Tidak ada produk yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $products->links() }}</div>
@endsection

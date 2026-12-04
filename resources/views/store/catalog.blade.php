@extends('layouts.app')

@section('title', 'Katalog Produk — NEURON SHOP')

@section('content')
<div class="max-w-7xl mx-auto px-4 pt-6" x-data="{ filterDrawer: false }">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <span class="comic-badge comic-accent-bg mb-1">KATALOG LENGKAP</span>
            <h1 class="font-comic text-3xl sm:text-4xl">ARSENAL NEURON SHOP</h1>
            <p class="text-xs font-mono text-neutral-600">Menampilkan {{ $products->total() }} produk siap kirim</p>
        </div>

        <div class="flex items-center gap-2">
            <button @click="filterDrawer = !filterDrawer" type="button" class="lg:hidden comic-btn comic-btn-white px-4 py-2 rounded text-xs">
                Filter Katalog
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Filter Panel --}}
        <aside :class="filterDrawer ? 'block' : 'hidden lg:block'" class="lg:col-span-3">
            <form method="GET" action="{{ route('catalog.index') }}" class="comic-panel p-4 rounded-md space-y-4 sticky top-24">
                <div class="flex items-center justify-between border-b-2 border-ink pb-2">
                    <h2 class="font-comic text-lg">FILTER PANEL</h2>
                    <a href="{{ route('catalog.index') }}" class="text-xs font-extrabold underline text-crimson">Reset</a>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Kata Kunci / SKU</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Contoh: MK-75, OLED..." class="comic-input rounded text-sm">
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Kategori</label>
                    <select name="category" class="comic-input rounded text-sm">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->slug }}" @selected(request('category') === $cat->slug)>
                                {{ $cat->name }} ({{ $cat->products_count }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Harga Min</label>
                        <input type="number" name="min_price" value="{{ request('min_price') }}" min="0" placeholder="0" class="comic-input rounded text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Harga Max</label>
                        <input type="number" name="max_price" value="{{ request('max_price') }}" min="0" placeholder="5000000" class="comic-input rounded text-xs">
                    </div>
                </div>

                @if($availableBadges->isNotEmpty())
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Tag Produk</label>
                        <select name="badge" class="comic-input rounded text-sm">
                            <option value="">Semua Tag</option>
                            @foreach($availableBadges as $badge)
                                <option value="{{ $badge }}" @selected(request('badge') === $badge)>{{ $badge }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Urutkan</label>
                    <select name="sort" class="comic-input rounded text-sm">
                        <option value="newest" @selected($sort === 'newest')>Terbaru</option>
                        <option value="popular" @selected($sort === 'popular')>Terlaris</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>Harga Termurah</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>Harga Termahal</option>
                    </select>
                </div>

                <div class="space-y-2 pt-1 text-xs font-bold">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock')) class="w-4 h-4 accent-ink">
                        <span>Hanya yang tersedia (Ready Stock)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="promo" value="1" @checked(request()->boolean('promo')) class="w-4 h-4 accent-ink">
                        <span>Sedang Diskon / Promo</span>
                    </label>
                </div>

                <button type="submit" class="w-full comic-btn comic-btn-primary py-2.5 rounded text-xs">
                    TERAPKAN FILTER
                </button>
            </form>
        </aside>

        {{-- Product Grid --}}
        <div class="lg:col-span-9 space-y-6">
            @if($products->isEmpty())
                <div class="comic-panel p-10 rounded-md text-center bg-halftone space-y-4">
                    <span class="comic-badge bg-crimson text-white text-sm">ZONK!</span>
                    <h3 class="font-comic text-2xl">PRODUK TIDAK DITEMUKAN</h3>
                    <p class="text-sm font-medium text-neutral-700">Coba ubah filter harga, kategori, atau kata kunci pencarianmu.</p>
                    <a href="{{ route('catalog.index') }}" class="comic-btn comic-btn-primary px-5 py-2.5 rounded text-xs">
                        TAMPILKAN SEMUA PRODUK
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                    @foreach($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>

                <div class="pt-2">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

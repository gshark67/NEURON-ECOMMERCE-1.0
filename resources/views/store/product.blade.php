@extends('layouts.app')

@section('title', $product->name.' — NEURON SHOP')

@section('content')
@php
    $gallery = $product->galleryUrls();
    $inWishlist = in_array($product->id, $globalWishlistIds ?? [], true);
@endphp

<div class="max-w-7xl mx-auto px-4 pt-6 space-y-12">
    {{-- Breadcrumb --}}
    <nav class="flex flex-wrap items-center gap-2 text-xs font-mono font-bold">
        <a href="{{ route('home') }}" class="hover:underline">BERANDA</a>
        <span>/</span>
        <a href="{{ route('catalog.index', ['category' => $product->category?->slug]) }}" class="hover:underline">
            {{ strtoupper($product->category?->name ?? 'KATALOG') }}
        </a>
        <span>/</span>
        <span class="text-neutral-600">{{ $product->sku }}</span>
    </nav>

    {{-- Main Detail Panel --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8" x-data="{ activeImage: '{{ $gallery[0] }}', qty: 1 }">
        {{-- Gallery --}}
        <div class="lg:col-span-6 space-y-3">
            <div class="comic-panel-lg rounded-lg overflow-hidden bg-paper aspect-[4/3] relative">
                <img :src="activeImage" alt="{{ $product->name }}" class="w-full h-full object-cover">
                @if($product->badge)
                    <span class="absolute top-3 left-3 comic-badge comic-accent-bg text-xs">{{ $product->badge }}</span>
                @endif
                @if($product->hasDiscount())
                    <span class="absolute top-3 right-3 comic-badge bg-crimson text-white text-xs">-{{ $product->discountPercent() }}%</span>
                @endif
            </div>

            @if(count($gallery) > 1)
                <div class="grid grid-cols-4 sm:grid-cols-5 gap-2.5">
                    @foreach($gallery as $imgUrl)
                        <button
                            type="button"
                            @click="activeImage = '{{ $imgUrl }}'"
                            :class="activeImage === '{{ $imgUrl }}' ? 'ring-3 ring-ink shadow-[3px_3px_0px_#ffe600]' : 'opacity-80 hover:opacity-100'"
                            class="border-2 border-ink rounded overflow-hidden aspect-square bg-white cursor-pointer"
                        >
                            <img src="{{ $imgUrl }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Purchase & Specs --}}
        <div class="lg:col-span-6 space-y-5">
            <div class="comic-panel p-6 rounded-lg space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="comic-badge bg-tone">{{ $product->category?->name }}</span>
                    <span class="text-xs font-mono font-bold text-neutral-600">SKU: {{ $product->sku }} • {{ $product->sold_count }} terjual</span>
                </div>

                <h1 class="font-comic text-3xl sm:text-4xl leading-tight">{{ $product->name }}</h1>

                <div class="flex items-center gap-3 text-xs font-bold">
                    <span class="px-2.5 py-1 bg-ink text-volt rounded font-mono">
                        ★ {{ $avgRating > 0 ? $avgRating : 'BARU' }} ({{ $product->reviews->count() }} ulasan)
                    </span>
                    <span class="px-2.5 py-1 border-2 border-ink rounded font-mono {{ $product->stock > 0 ? 'bg-emerald-ink' : 'bg-crimson text-white' }}">
                        {{ $product->stock > 0 ? "STOK TERSEDIA: {$product->stock}" : 'STOK HABIS' }}
                    </span>
                </div>

                <div class="py-3 border-y-2 border-dashed border-ink">
                    @if($product->hasDiscount())
                        <p class="text-sm font-mono line-through text-neutral-500">
                            {{ \App\Models\Product::formatRupiah($product->price) }}
                        </p>
                    @endif
                    <p class="font-comic text-4xl text-ink">
                        {{ \App\Models\Product::formatRupiah($product->effectivePrice()) }}
                    </p>
                </div>

                <p class="text-sm leading-relaxed text-neutral-800 whitespace-pre-line">{{ $product->description }}</p>

                {{-- Actions --}}
                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <form method="POST" action="{{ route('cart.store') }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <div class="flex items-center border-2.5 border-ink rounded bg-white shadow-[3px_3px_0px_#09090b]">
                            <button type="button" @click="qty = Math.max(1, qty - 1)" class="px-3 py-2 font-black text-base hover:bg-tone cursor-pointer">-</button>
                            <input type="number" name="quantity" x-model="qty" min="1" max="{{ max(1, $product->stock) }}" class="w-12 text-center font-mono font-bold text-sm outline-none">
                            <button type="button" @click="qty = Math.min({{ max(1, $product->stock) }}, qty + 1)" class="px-3 py-2 font-black text-base hover:bg-tone cursor-pointer">+</button>
                        </div>

                        <button
                            type="submit"
                            @disabled($product->stock < 1)
                            title="{{ $product->stock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis' }}"
                            aria-label="{{ $product->stock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis' }}"
                            class="comic-btn comic-btn-primary px-5 py-2.5 rounded flex items-center justify-center"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v4m-2-2h4" />
                            </svg>
                            <span class="sr-only">{{ $product->stock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis' }}</span>
                        </button>
                    </form>

                    @auth
                        <form method="POST" action="{{ route('wishlist.toggle') }}">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <button type="submit" class="comic-btn {{ $inWishlist ? 'comic-btn-danger' : 'comic-btn-white' }} px-4 py-3 rounded text-sm" title="Simpan Wishlist">
                                ♥ {{ $inWishlist ? 'Tersimpan' : 'Wishlist' }}
                            </button>
                        </form>
                    @endauth
                </div>
            </div>

            {{-- Technical Specs --}}
            @if(!empty($product->specs))
                <div class="comic-panel p-5 rounded-lg space-y-3">
                    <h2 class="font-comic text-xl border-b-2 border-ink pb-2">SPESIFIKASI TEKNIS</h2>
                    <dl class="divide-y-2 divide-dashed divide-neutral-300 text-sm">
                        @foreach($product->specs as $label => $value)
                            <div class="py-2 flex justify-between gap-4">
                                <dt class="font-extrabold text-neutral-600">{{ $label }}</dt>
                                <dd class="font-mono font-bold text-right">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </div>
    </div>

    {{-- Customer Reviews --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-5">
            <div class="comic-panel p-5 rounded-lg space-y-4">
                <h2 class="font-comic text-2xl">TULIS ULASAN PEMBACA</h2>
                @auth
                    <form method="POST" action="{{ route('catalog.review', $product) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-extrabold uppercase mb-1">Rating Bintang</label>
                            <select name="rating" class="comic-input rounded text-sm" required>
                                <option value="5">★★★★★ (5 - Sempurna!)</option>
                                <option value="4">★★★★☆ (4 - Mantap)</option>
                                <option value="3">★★★☆☆ (3 - Cukup Baik)</option>
                                <option value="2">★★☆☆☆ (2 - Kurang)</option>
                                <option value="1">★☆☆☆☆ (1 - Kecewa)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase mb-1">Judul Singkat</label>
                            <input type="text" name="title" placeholder="Contoh: Build quality solid banget!" class="comic-input rounded text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase mb-1">Komentar</label>
                            <textarea name="comment" rows="3" required placeholder="Ceritakan pengalamanmu memakai gear ini..." class="comic-input rounded text-sm"></textarea>
                        </div>
                        <button type="submit" class="w-full comic-btn comic-btn-dark py-2.5 rounded text-xs">
                            KIRIM ULASAN!
                        </button>
                    </form>
                @else
                    <p class="text-sm font-medium text-neutral-700">Masuk ke akunmu untuk memberi rating dan ulasan produk ini.</p>
                    <a href="{{ route('login') }}" class="comic-btn comic-btn-primary px-5 py-2.5 rounded text-xs">
                        MASUK UNTUK ULAS
                    </a>
                @endauth
            </div>
        </div>

        <div class="lg:col-span-7 space-y-4">
            <h2 class="font-comic text-2xl">ULASAN PENGGUNA ({{ $product->reviews->count() }})</h2>
            @forelse($product->reviews as $review)
                <div class="comic-panel-sm p-4 rounded-md space-y-2 bg-panel">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-full bg-ink text-white flex items-center justify-center font-comic text-xs overflow-hidden {{ $review->user->frameClass() }}">
                                @if($review->user->avatarUrl())
                                    <img src="{{ $review->user->avatarUrl() }}" alt="{{ $review->user->name }}" class="w-full h-full object-cover">
                                @else
                                    {{ $review->user->initials() }}
                                @endif
                            </div>
                            <div>
                                <p class="font-extrabold text-sm">{{ $review->user->name }}</p>
                                <p class="text-[11px] font-mono text-neutral-500">{{ $review->created_at->format('d M Y') }}</p>
                            </div>
                        </div>
                        <span class="comic-badge comic-accent-bg">{{ str_repeat('★', $review->rating) }}</span>
                    </div>
                    @if($review->title)
                        <p class="font-extrabold text-sm">{{ $review->title }}</p>
                    @endif
                    <p class="text-sm text-neutral-700">{{ $review->comment }}</p>
                </div>
            @empty
                <div class="comic-panel-sm p-6 rounded-md text-center bg-halftone">
                    <p class="text-sm font-bold">Belum ada ulasan. Jadilah pembaca komik pertama yang mengulas produk ini!</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Related Products --}}
    @if($relatedProducts->isNotEmpty())
        <section class="space-y-4">
            <h2 class="font-comic text-2xl sm:text-3xl">PRODUK SERUPA LAINNYA</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($relatedProducts as $related)
                    <x-product-card :product="$related" />
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection

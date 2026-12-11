@extends('layouts.app')

@section('title', 'Wishlist Saya — NEURON SHOP')

@section('content')
<div class="max-w-7xl mx-auto px-4 pt-6 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="comic-badge bg-crimson text-white mb-1">KOLEKSI FAVORIT</span>
            <h1 class="font-comic text-3xl sm:text-4xl">WISHLIST SAYA</h1>
        </div>
        <a href="{{ route('catalog.index') }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">
            Jelajahi Katalog →
        </a>
    </div>

    @if($wishlists->isEmpty())
        <div class="comic-panel p-12 rounded-lg text-center bg-halftone space-y-4">
            <h2 class="font-comic text-2xl">BELUM ADA PRODUK DI WISHLIST</h2>
            <p class="text-sm font-medium text-neutral-700">Klik tombol hati (♥) pada kartu produk untuk menyimpannya di sini.</p>
            <a href="{{ route('catalog.index') }}" class="comic-btn comic-btn-primary px-6 py-3 rounded text-xs">
                LIHAT KATALOG PRODUK
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($wishlists as $wish)
                <x-product-card :product="$wish->product" />
            @endforeach
        </div>
        <div>
            {{ $wishlists->links() }}
        </div>
    @endif
</div>
@endsection

@extends('layouts.app')

@section('title', ($storeSettings['store_name'] ?? 'NEURON SHOP').' — Koleksi Komponen Elektronika, Sensor, Modul, dan Perangkat IOT')

@section('content')
<div class="max-w-7xl mx-auto px-4 pt-6 space-y-12">
    {{-- Manga Inked Hero Panel --}}
    <section class="comic-panel-lg bg-halftone rounded-lg overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-between space-y-6 bg-panel/90 border-b-3 lg:border-b-0 lg:border-r-3 border-ink">
                <div class="space-y-4">
                    <div class="inline-flex items-center gap-2">
                        <span class="comic-badge comic-accent-bg">EDISI #01 • NVUGASI</span>
                        <span class="comic-badge bg-ink text-white">READY STOCK</span>
                    </div>

                    <h1 class="font-comic text-4xl sm:text-5xl lg:text-6xl leading-[0.95] tracking-tight">
                        {{ $storeSettings['hero_title'] ?? 'INKED TECH & CYBER GEAR' }}
                    </h1>

                    <p class="text-sm sm:text-base font-medium text-neutral-700 max-w-xl leading-relaxed">
                        {{ $storeSettings['hero_subtitle'] ?? 'Koleksi komponen elektronika, sensor, modul, dan perangkat IOT.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a href="{{ route('catalog.index') }}" class="comic-btn comic-btn-primary px-6 py-3 rounded-md text-sm">
                        JELAJAHI KATALOG →
                    </a>
                    <a href="{{ route('catalog.index', ['promo' => 1]) }}" class="comic-btn comic-btn-white px-5 py-3 rounded-md text-sm">
                        LIHAT PROMO!
                    </a>
                    <a href="{{ route('ai-chat.index') }}" class="comic-btn comic-btn-dark px-5 py-3 rounded-md text-sm">
                        ⚡ TANYA AI
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5 p-6 sm:p-8 bg-speedlines flex flex-col items-center justify-center relative">
                <div class="absolute top-3 right-3 comic-badge bg-crimson text-white rotate-6">ZAP!!</div>
                <div class="w-48 h-48 sm:w-60 sm:h-60 rounded-full border-4 border-ink shadow-[8px_8px_0px_#09090b] overflow-hidden bg-white">
                    <img src="{{ asset('images/neuron-logo.jpeg') }}" alt="NEURON SHOP Emblem" class="w-full h-full object-cover">
                </div>
                <div class="mt-5 comic-panel-sm px-4 py-2 rounded bg-panel text-center">
                    <p class="font-comic text-sm tracking-wide">KOMPONEN • CONTROLLER • SENSOR</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Active Coupons Speech Bubbles --}}
    @if($activeCoupons->isNotEmpty())
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($activeCoupons as $coupon)
                <div class="comic-panel-sm p-4 rounded-md bg-panel flex items-center justify-between gap-3">
                    <div>
                        <span class="comic-badge comic-accent-bg mb-1">KUPON AKTIF</span>
                        <p class="font-comic text-xl tracking-wider">{{ $coupon->code }}</p>
                        <p class="text-xs font-semibold text-neutral-600">
                            Min. belanja {{ \App\Models\Product::formatRupiah($coupon->min_order) }}
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="inline-block px-3 py-1.5 bg-ink text-volt font-comic text-lg rounded">
                            {{ $coupon->type === 'percent' ? "-{$coupon->value}%" : '-'.\App\Models\Product::formatRupiah($coupon->value) }}
                        </span>
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    {{-- Categories Comic Strip --}}
    <section class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <span class="comic-badge bg-ink text-white mb-1">KATEGORI</span>
                <h2 class="font-comic text-2xl sm:text-3xl">KATEGORI PILIHAN</h2>
            </div>
            <a href="{{ route('catalog.index') }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">
                Semua →
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
            @foreach($categories as $category)
                <a href="{{ route('catalog.index', ['category' => $category->slug]) }}" class="comic-panel-sm rounded-md overflow-hidden bg-panel hover:-translate-y-1 transition-transform flex flex-col">
                    <div class="aspect-[4/3] bg-paper border-b-2 border-ink overflow-hidden relative">
                        <img src="{{ $category->imageUrl() ?? asset('images/neuron-logo.jpeg') }}" alt="{{ $category->name }}" class="w-full h-full object-cover">
                        @if($category->badge_text)
                            <span class="absolute bottom-1.5 left-1.5 comic-badge comic-accent-bg text-[10px]">{{ $category->badge_text }}</span>
                        @endif
                    </div>
                    <div class="p-2.5 flex-1 flex flex-col justify-between">
                        <h3 class="font-extrabold text-xs sm:text-sm leading-tight">{{ $category->name }}</h3>
                        <p class="text-[11px] font-mono text-neutral-600 mt-1">{{ $category->products_count }} item</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Featured Products --}}
    <section class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <span class="comic-badge comic-accent-bg mb-1">UNGGULAN</span>
                <h2 class="font-comic text-2xl sm:text-3xl">PRODUK UNGGULAN</h2>
            </div>
            <a href="{{ route('catalog.index', ['sort' => 'popular']) }}" class="comic-btn comic-btn-dark px-4 py-2 rounded text-xs">
                Terlaris →
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($featuredProducts as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </section>

    {{-- Latest Arrivals --}}
    <section class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <span class="comic-badge bg-cyan-ink text-ink mb-1">TERBARU</span>
                <h2 class="font-comic text-2xl sm:text-3xl">RILIS TERBARU</h2>
            </div>
            <a href="{{ route('catalog.index', ['sort' => 'newest']) }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">
                Lihat Katalog →
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($latestProducts as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </section>
</div>
@endsection

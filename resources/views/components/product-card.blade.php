@props(['product'])

@php
    $inWishlist = in_array($product->id, $globalWishlistIds ?? [], true);
@endphp

<article class="comic-panel rounded-md overflow-hidden flex flex-col justify-between group bg-panel">
    <div>
        {{-- Product Artwork --}}
        <div class="relative aspect-[4/3] bg-paper border-b-3 border-ink overflow-hidden">
            <a href="{{ route('catalog.show', $product) }}" class="block w-full h-full">
                <img
                    src="{{ $product->imageUrl() }}"
                    alt="{{ $product->name }}"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                    loading="lazy"
                >
            </a>

            {{-- Comic SFX Badges --}}
            <div class="absolute top-2.5 left-2.5 flex flex-wrap gap-1.5">
                @if($product->badge)
                    <span class="comic-badge comic-skew {{ $product->badge === 'HOT!' ? 'bg-crimson text-white' : 'comic-accent-bg' }}">
                        <span class="comic-unskew">{{ $product->badge }}</span>
                    </span>
                @endif
                @if($product->hasDiscount())
                    <span class="comic-badge bg-ink text-volt">-{{ $product->discountPercent() }}%</span>
                @endif
            </div>

            {{-- Wishlist Toggle --}}
            @auth
                <form method="POST" action="{{ route('wishlist.toggle') }}" class="absolute top-2.5 right-2.5">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button
                        type="submit"
                        title="{{ $inWishlist ? 'Hapus dari Wishlist' : 'Simpan ke Wishlist' }}"
                        class="w-8 h-8 rounded-full border-2 border-ink shadow-[2px_2px_0px_#09090b] flex items-center justify-center text-sm font-black cursor-pointer transition-transform hover:scale-110 {{ $inWishlist ? 'bg-crimson text-white' : 'bg-white text-ink' }}"
                    >
                        ♥
                    </button>
                </form>
            @endauth

            @if($product->stock < 1)
                <div class="absolute inset-0 bg-ink/70 flex items-center justify-center">
                    <span class="comic-badge bg-crimson text-white text-sm px-3 py-1 rotate-[-6deg]">STOK HABIS!</span>
                </div>
            @endif
        </div>

        {{-- Info --}}
        <div class="p-3.5 space-y-2">
            <div class="flex items-center justify-between gap-2 text-[11px] font-mono">
                <span class="px-2 py-0.5 bg-tone border border-ink font-bold uppercase truncate">
                    {{ $product->category?->name ?? 'Gear' }}
                </span>
                <span class="text-neutral-600 shrink-0">Stok: {{ $product->stock }}</span>
            </div>

            <a href="{{ route('catalog.show', $product) }}" class="block">
                <h3 class="font-extrabold text-sm sm:text-base leading-snug line-clamp-2 group-hover:underline">
                    {{ $product->name }}
                </h3>
            </a>

            @if($product->summary)
                <p class="text-xs text-neutral-600 line-clamp-2">{{ $product->summary }}</p>
            @endif
        </div>
    </div>

    {{-- Price & Quick Add --}}
    <div class="px-3.5 pb-3.5 pt-2 border-t-2 border-dashed border-neutral-300 flex items-center justify-between gap-2">
        <div>
            @if($product->hasDiscount())
                <span class="block text-[11px] font-mono line-through text-neutral-500">
                    {{ \App\Models\Product::formatRupiah($product->price) }}
                </span>
            @endif
            <span class="font-comic text-lg sm:text-xl text-ink">
                {{ \App\Models\Product::formatRupiah($product->effectivePrice()) }}
            </span>
        </div>

        <form method="POST" action="{{ route('cart.store') }}">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="quantity" value="1">
            <button
                type="submit"
                @disabled($product->stock < 1)
                class="comic-btn comic-btn-primary px-3 py-2 rounded text-xs"
            >
                + BELI
            </button>
        </form>
    </div>
</article>

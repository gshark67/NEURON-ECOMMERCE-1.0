@extends('layouts.app')

@section('title', 'Keranjang Belanja — NEURON SHOP')

@section('content')
<div class="max-w-7xl mx-auto px-4 pt-6 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="comic-badge comic-accent-bg mb-1">TAS BELANJA</span>
            <h1 class="font-comic text-3xl sm:text-4xl">KERANJANG KOMIKMU</h1>
        </div>
        <a href="{{ route('catalog.index') }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">
            ← Lanjut Belanja
        </a>
    </div>

    @if($items->isEmpty())
        <div class="comic-panel p-12 rounded-lg text-center bg-halftone space-y-4">
            <span class="comic-badge bg-ink text-volt text-sm">KOSONG!</span>
            <h2 class="font-comic text-3xl">KERANJANG MASIH SEPI</h2>
            <p class="text-sm font-medium text-neutral-700 max-w-md mx-auto">
                Ayo pilih keyboard mekanikal, cyberdeck retro, atau merch manga favoritmu dari katalog NEURON SHOP.
            </p>
            <a href="{{ route('catalog.index') }}" class="comic-btn comic-btn-primary px-6 py-3 rounded text-sm">
                BUKA KATALOG →
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Cart Items --}}
            <div class="lg:col-span-8 space-y-4">
                @foreach($items as $item)
                    <div class="comic-panel-sm p-4 rounded-md flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-panel">
                        <div class="flex items-center gap-4 min-w-0 flex-1">
                            <a href="{{ route('catalog.show', $item->product) }}" class="w-20 h-20 border-2 border-ink rounded overflow-hidden shrink-0 bg-paper">
                                <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" class="w-full h-full object-cover">
                            </a>
                            <div class="min-w-0">
                                <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 bg-tone border border-ink">
                                    {{ $item->product->sku }}
                                </span>
                                <a href="{{ route('catalog.show', $item->product) }}" class="block font-extrabold text-sm sm:text-base hover:underline mt-1">
                                    {{ $item->product->name }}
                                </a>
                                <p class="text-xs font-mono font-bold text-neutral-700 mt-0.5">
                                    {{ \App\Models\Product::formatRupiah($item->product->effectivePrice()) }} / unit (Stok: {{ $item->product->stock }})
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto justify-between sm:justify-end">
                            <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center gap-1.5">
                                @csrf
                                @method('PATCH')
                                <input
                                    type="number"
                                    name="quantity"
                                    value="{{ $item->quantity }}"
                                    min="1"
                                    max="{{ max(1, $item->product->stock) }}"
                                    class="comic-input w-16 py-1.5 text-center font-mono text-sm rounded"
                                >
                                <button type="submit" class="comic-btn comic-btn-white px-2.5 py-1.5 rounded text-[11px]">
                                    Ubah
                                </button>
                            </form>

                            <p class="font-comic text-xl">
                                {{ \App\Models\Product::formatRupiah($item->lineTotal()) }}
                            </p>

                            <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="comic-btn comic-btn-danger px-2.5 py-1.5 rounded text-[11px]" title="Hapus">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Summary --}}
            <div class="lg:col-span-4 space-y-4">
                <div
                    class="comic-panel p-5 rounded-lg space-y-4 sticky top-24"
                    x-data="{
                        code: '',
                        discount: 0,
                        message: '',
                        valid: false,
                        async checkCoupon() {
                            const res = await fetch('{{ route('cart.coupon') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({ code: this.code })
                            });
                            const data = await res.json();
                            this.valid = !!data.valid;
                            this.discount = data.discount || 0;
                            this.message = data.message || '';
                        }
                    }"
                >
                    <h2 class="font-comic text-2xl border-b-2 border-ink pb-2">RINGKASAN BELANJA</h2>

                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between font-bold">
                            <span>Subtotal ({{ $items->sum('quantity') }} item)</span>
                            <span class="font-mono">{{ \App\Models\Product::formatRupiah($subtotal) }}</span>
                        </div>
                        <template x-if="discount > 0">
                            <div class="flex justify-between font-bold text-emerald-700">
                                <span>Estimasi Diskon (<span x-text="code.toUpperCase()"></span>)</span>
                                <span class="font-mono">-Rp <span x-text="discount.toLocaleString('id-ID')"></span></span>
                            </div>
                        </template>
                    </div>

                    {{-- Coupon Checker --}}
                    <div class="pt-2 border-t-2 border-dashed border-neutral-300 space-y-2">
                        <label class="block text-xs font-extrabold uppercase">Cek Kode Kupon</label>
                        <div class="flex gap-2">
                            <input type="text" x-model="code" placeholder="NEURON10" class="comic-input rounded text-xs uppercase">
                            <button type="button" @click="checkCoupon()" class="comic-btn comic-btn-dark px-3 py-2 rounded text-xs shrink-0">
                                CEK
                            </button>
                        </div>
                        <p x-show="message" x-text="message" class="text-xs font-bold" :class="valid ? 'text-emerald-700' : 'text-crimson'"></p>
                    </div>

                    @if($activeCoupons->isNotEmpty())
                        <div class="bg-tone p-2.5 border-2 border-ink rounded text-[11px] font-mono space-y-1">
                            <p class="font-extrabold uppercase">Kupon Tersedia:</p>
                            @foreach($activeCoupons as $c)
                                <p>• <strong>{{ $c->code }}</strong> (min {{ \App\Models\Product::formatRupiah($c->min_order) }})</p>
                            @endforeach
                        </div>
                    @endif

                    <a href="{{ route('checkout.index') }}" class="w-full comic-btn comic-btn-primary py-3 rounded text-sm">
                        LANJUT KE CHECKOUT →
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@extends('layouts.app')

@section('title', 'Checkout — NEURON SHOP')

@section('content')
<div class="max-w-7xl mx-auto px-4 pt-6 space-y-6">
    <div>
        <span class="comic-badge comic-accent-bg mb-1">LANGKAH AKHIR</span>
        <h1 class="font-comic text-3xl sm:text-4xl">CHECKOUT PESANAN</h1>
    </div>

    <form
        method="POST"
        action="{{ route('checkout.store') }}"
        class="grid grid-cols-1 lg:grid-cols-12 gap-6"
        x-data="{
            subtotal: {{ $subtotal }},
            shippingMethod: '{{ old('shipping_method', 'regular') }}',
            shippingCosts: {
                regular: {{ $shippingOptions['regular']['cost'] }},
                express: {{ $shippingOptions['express']['cost'] }},
                instant: {{ $shippingOptions['instant']['cost'] }}
            },
            couponCode: '{{ old('coupon_code', '') }}',
            discount: 0,
            couponMsg: '',
            couponOk: false,
            get shippingCost() {
                return this.shippingCosts[this.shippingMethod] ?? 0;
            },
            get grandTotal() {
                return Math.max(0, this.subtotal + this.shippingCost - this.discount);
            },
            async applyCoupon() {
                if (!this.couponCode.trim()) return;
                const res = await fetch('{{ route('cart.coupon') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ code: this.couponCode })
                });
                const data = await res.json();
                this.couponOk = !!data.valid;
                this.discount = data.discount || 0;
                this.couponMsg = data.message || '';
            }
        }"
    >
        @csrf

        {{-- Shipping & Payment Form --}}
        <div class="lg:col-span-7 space-y-6">
            <div class="comic-panel p-6 rounded-lg space-y-4">
                <h2 class="font-comic text-2xl border-b-2 border-ink pb-2">1. ALAMAT PENGIRIMAN</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Nama Penerima *</label>
                        <input type="text" name="recipient_name" value="{{ old('recipient_name', $user->name) }}" required class="comic-input rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Nomor Telepon / WA *</label>
                        <input type="text" name="recipient_phone" value="{{ old('recipient_phone', $user->phone) }}" required placeholder="0812xxxxxxxx" class="comic-input rounded text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Alamat Lengkap *</label>
                    <textarea name="shipping_address" rows="3" required placeholder="Jalan, nomor rumah, RT/RW, patokan..." class="comic-input rounded text-sm">{{ old('shipping_address', $user->address) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Kota / Kabupaten *</label>
                        <input type="text" name="shipping_city" value="{{ old('shipping_city', $user->city) }}" required class="comic-input rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Kode Pos *</label>
                        <input type="text" name="shipping_postal_code" value="{{ old('shipping_postal_code', $user->postal_code) }}" required class="comic-input rounded text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Catatan Pesanan (Opsional)</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Bungkus bubble wrap ekstra" class="comic-input rounded text-sm">
                </div>
            </div>

            <div class="comic-panel p-6 rounded-lg space-y-4">
                <h2 class="font-comic text-2xl border-b-2 border-ink pb-2">2. KURIR & PEMBAYARAN</h2>

                <div class="space-y-2">
                    <label class="block text-xs font-extrabold uppercase">Metode Pengiriman</label>
                    <div class="grid grid-cols-1 gap-2.5">
                        @foreach($shippingOptions as $key => $opt)
                            <label class="comic-panel-sm p-3 rounded flex items-center justify-between gap-3 cursor-pointer" :class="shippingMethod === '{{ $key }}' ? 'comic-accent-bg' : 'bg-white'">
                                <span class="flex items-center gap-2.5 text-sm font-extrabold">
                                    <input type="radio" name="shipping_method" value="{{ $key }}" x-model="shippingMethod" class="w-4 h-4 accent-ink">
                                    <span>{{ $opt['label'] }}</span>
                                </span>
                                <span class="font-mono font-black text-sm">
                                    {{ $opt['cost'] === 0 ? 'GRATIS!' : \App\Models\Product::formatRupiah($opt['cost']) }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-2 pt-2">
                    <label class="block text-xs font-extrabold uppercase">Metode Pembayaran</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        @foreach(['bank_transfer' => 'Transfer Bank', 'qris' => 'QRIS InkPay', 'cod' => 'Bayar di Tempat (COD)'] as $pmKey => $pmLabel)
                            <label class="comic-panel-sm p-3 rounded flex items-center gap-2 text-xs font-extrabold cursor-pointer bg-white">
                                <input type="radio" name="payment_method" value="{{ $pmKey }}" @checked(old('payment_method', 'bank_transfer') === $pmKey) class="w-4 h-4 accent-ink">
                                <span>{{ $pmLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Order Summary --}}
        <div class="lg:col-span-5">
            <div class="comic-panel p-6 rounded-lg space-y-4 sticky top-24">
                <h2 class="font-comic text-2xl border-b-2 border-ink pb-2">RINGKASAN ITEM</h2>

                <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                    @foreach($items as $item)
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" class="w-12 h-12 object-cover border-2 border-ink rounded shrink-0">
                                <div class="min-w-0">
                                    <p class="font-extrabold truncate">{{ $item->product->name }}</p>
                                    <p class="text-xs font-mono text-neutral-600">{{ $item->quantity }} × {{ \App\Models\Product::formatRupiah($item->product->effectivePrice()) }}</p>
                                </div>
                            </div>
                            <span class="font-mono font-bold shrink-0">{{ \App\Models\Product::formatRupiah($item->lineTotal()) }}</span>
                        </div>
                    @endforeach
                </div>

                {{-- Coupon --}}
                <div class="pt-3 border-t-2 border-dashed border-neutral-300 space-y-2">
                    <label class="block text-xs font-extrabold uppercase">Kode Kupon</label>
                    <div class="flex gap-2">
                        <input type="text" name="coupon_code" x-model="couponCode" placeholder="NEURON10" class="comic-input rounded text-xs uppercase">
                        <button type="button" @click="applyCoupon()" class="comic-btn comic-btn-dark px-3 py-2 rounded text-xs shrink-0">
                            PAKAI
                        </button>
                    </div>
                    <p x-show="couponMsg" x-text="couponMsg" class="text-xs font-bold" :class="couponOk ? 'text-emerald-700' : 'text-crimson'"></p>
                </div>

                {{-- Totals --}}
                <div class="pt-3 border-t-2 border-ink space-y-2 text-sm">
                    <div class="flex justify-between font-bold">
                        <span>Subtotal</span>
                        <span class="font-mono">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between font-bold">
                        <span>Ongkos Kirim</span>
                        <span class="font-mono" x-text="shippingCost === 0 ? 'GRATIS' : 'Rp ' + shippingCost.toLocaleString('id-ID')"></span>
                    </div>
                    <template x-if="discount > 0">
                        <div class="flex justify-between font-bold text-emerald-700">
                            <span>Diskon Kupon</span>
                            <span class="font-mono">-Rp <span x-text="discount.toLocaleString('id-ID')"></span></span>
                        </div>
                    </template>
                    <div class="flex justify-between items-center pt-2 border-t-2 border-ink">
                        <span class="font-comic text-xl">TOTAL BAYAR</span>
                        <span class="font-comic text-2xl" x-text="'Rp ' + grandTotal.toLocaleString('id-ID')"></span>
                    </div>
                </div>

                <button type="submit" class="w-full comic-btn comic-btn-primary py-3.5 rounded text-sm">
                    BUAT PESANAN SEKARANG! →
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

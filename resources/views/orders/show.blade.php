@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_number.' — NEURON SHOP')

@section('content')
<div class="max-w-5xl mx-auto px-4 pt-6 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('orders.index') }}" class="text-xs font-extrabold underline">← Kembali ke Pesanan Saya</a>
            <h1 class="font-comic text-3xl sm:text-4xl mt-1">{{ $order->order_number }}</h1>
            <p class="text-xs font-mono text-neutral-600">Dibuat pada {{ $order->created_at->format('d M Y, H:i') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="comic-badge text-sm px-3 py-1.5 {{ $order->statusBadgeColor() }}">{{ $order->statusLabel() }}</span>
            <a href="{{ route('orders.invoice', $order) }}" target="_blank" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">
                Cetak Invoice
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-5">
            {{-- Order Items --}}
            <div class="comic-panel p-5 rounded-lg space-y-3">
                <h2 class="font-comic text-xl border-b-2 border-ink pb-2">ITEM PESANAN</h2>
                <div class="divide-y-2 divide-dashed divide-neutral-300">
                    @foreach($order->items as $item)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <img src="{{ $item->imageUrl() }}" alt="{{ $item->product_name }}" class="w-14 h-14 object-cover border-2 border-ink rounded shrink-0">
                                <div class="min-w-0">
                                    <p class="font-extrabold text-sm truncate">{{ $item->product_name }}</p>
                                    <p class="text-xs font-mono text-neutral-600">{{ $item->product_sku }} • {{ $item->quantity }} × {{ \App\Models\Product::formatRupiah($item->unit_price) }}</p>
                                </div>
                            </div>
                            <span class="font-mono font-black text-sm shrink-0">{{ \App\Models\Product::formatRupiah($item->line_total) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Shipping Info --}}
            <div class="comic-panel p-5 rounded-lg space-y-2 text-sm">
                <h2 class="font-comic text-xl border-b-2 border-ink pb-2">INFO PENGIRIMAN</h2>
                <p><strong>Penerima:</strong> {{ $order->recipient_name }} ({{ $order->recipient_phone }})</p>
                <p><strong>Alamat:</strong> {{ $order->shipping_address }}, {{ $order->shipping_city }} {{ $order->shipping_postal_code }}</p>
                <p><strong>Kurir:</strong> <span class="uppercase font-mono font-bold">{{ $order->shipping_method }}</span></p>
                @if($order->tracking_number)
                    <p><strong>Nomor Resi:</strong> <span class="px-2 py-0.5 bg-volt border border-ink font-mono font-black">{{ $order->tracking_number }}</span></p>
                @endif
                @if($order->notes)
                    <p><strong>Catatan:</strong> {{ $order->notes }}</p>
                @endif
            </div>
        </div>

        {{-- Payment & Proof --}}
        <div class="lg:col-span-5 space-y-5">
            <div class="comic-panel p-5 rounded-lg space-y-3">
                <h2 class="font-comic text-xl border-b-2 border-ink pb-2">RINCIAN PEMBAYARAN</h2>
                <div class="space-y-1.5 text-sm">
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <span class="font-mono font-bold">{{ \App\Models\Product::formatRupiah($order->subtotal) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Ongkos Kirim</span>
                        <span class="font-mono font-bold">{{ \App\Models\Product::formatRupiah($order->shipping_cost) }}</span>
                    </div>
                    @if($order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700 font-bold">
                            <span>Diskon ({{ $order->coupon_code }})</span>
                            <span class="font-mono">-{{ \App\Models\Product::formatRupiah($order->discount_amount) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between items-center pt-2 border-t-2 border-ink">
                        <span class="font-comic text-xl">TOTAL</span>
                        <span class="font-comic text-2xl">{{ \App\Models\Product::formatRupiah($order->total) }}</span>
                    </div>
                </div>

                @if($order->payment_method !== 'cod' && !empty($storeSettings['bank_account_info']))
                    <div class="p-3 bg-tone border-2 border-ink rounded text-xs font-mono">
                        <p class="font-extrabold uppercase mb-1">Instruksi Pembayaran ({{ strtoupper($order->payment_method) }}):</p>
                        <p>{{ $storeSettings['bank_account_info'] }}</p>
                    </div>
                @endif
            </div>

            @if(in_array($order->status, ['pending', 'paid'], true) && $order->payment_method !== 'cod')
                <div class="comic-panel p-5 rounded-lg space-y-3">
                    <h2 class="font-comic text-xl">BUKTI PEMBAYARAN</h2>
                    @if($order->paymentProofUrl())
                        <a href="{{ $order->paymentProofUrl() }}" target="_blank" class="block border-2 border-ink rounded overflow-hidden">
                            <img src="{{ $order->paymentProofUrl() }}" alt="Bukti Bayar" class="w-full max-h-56 object-contain bg-paper">
                        </a>
                    @endif

                    <form method="POST" action="{{ route('orders.proof', $order) }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <input type="file" name="payment_proof" accept="image/*" required class="comic-input rounded text-xs py-1.5">
                        <button type="submit" class="w-full comic-btn comic-btn-primary py-2.5 rounded text-xs">
                            {{ $order->paymentProofUrl() ? 'GANTI BUKTI BAYAR (AUTO-KOMPRES)' : 'UNGGAH BUKTI BAYAR' }}
                        </button>
                    </form>
                </div>
            @endif

            @if($order->status === 'pending')
                <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan ini? Stok produk akan dikembalikan.');">
                    @csrf
                    <button type="submit" class="w-full comic-btn comic-btn-danger py-2.5 rounded text-xs">
                        BATALKAN PESANAN
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Pesanan Saya — NEURON SHOP')

@section('content')
<div class="max-w-7xl mx-auto px-4 pt-6 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="comic-badge comic-accent-bg mb-1">ORDER LOGS</span>
            <h1 class="font-comic text-3xl sm:text-4xl">RIWAYAT PESANAN SAYA</h1>
        </div>
        <a href="{{ route('catalog.index') }}" class="comic-btn comic-btn-primary px-4 py-2 rounded text-xs">
            + Belanja Lagi
        </a>
    </div>

    {{-- Status Tabs --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('orders.index') }}" class="comic-btn px-3 py-1.5 rounded text-xs {{ !request('status') ? 'comic-btn-dark' : 'comic-btn-white' }}">
            Semua
        </a>
        @foreach(\App\Models\Order::STATUSES as $key => $label)
            <a href="{{ route('orders.index', ['status' => $key]) }}" class="comic-btn px-3 py-1.5 rounded text-xs {{ request('status') === $key ? 'comic-btn-primary' : 'comic-btn-white' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if($orders->isEmpty())
        <div class="comic-panel p-12 rounded-lg text-center bg-halftone space-y-4">
            <h2 class="font-comic text-2xl">BELUM ADA PESANAN</h2>
            <p class="text-sm font-medium text-neutral-700">Pesanan yang kamu checkout akan muncul lengkap dengan resi dan invoice komik di sini.</p>
            <a href="{{ route('catalog.index') }}" class="comic-btn comic-btn-primary px-6 py-3 rounded text-xs">
                MULAI BELANJA →
            </a>
        </div>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
                <div class="comic-panel-sm p-5 rounded-md bg-panel space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-dashed border-neutral-300 pb-3">
                        <div>
                            <span class="font-mono font-black text-sm">{{ $order->order_number }}</span>
                            <span class="text-xs font-mono text-neutral-600 ml-2">{{ $order->created_at->format('d M Y H:i') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="comic-badge {{ $order->statusBadgeColor() }}">{{ $order->statusLabel() }}</span>
                            <a href="{{ route('orders.show', $order) }}" class="comic-btn comic-btn-dark px-3 py-1.5 rounded text-xs">
                                Detail →
                            </a>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="text-xs font-semibold text-neutral-700">
                            {{ $order->items->count() }} jenis produk •
                            Kurir: <strong class="uppercase">{{ $order->shipping_method }}</strong>
                            @if($order->tracking_number)
                                • Resi: <strong class="font-mono">{{ $order->tracking_number }}</strong>
                            @endif
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-mono text-neutral-600 block">Total Bayar</span>
                            <span class="font-comic text-2xl">{{ \App\Models\Product::formatRupiah($order->total) }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div>{{ $orders->links() }}</div>
    @endif
</div>
@endsection

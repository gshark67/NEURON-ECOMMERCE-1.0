@extends('layouts.admin')

@section('title', 'Dashboard Admin — NEURON SHOP')
@section('heading', 'DASHBOARD OVERVIEW')
@section('subheading', 'Ringkasan performa katalog, stok, dan pesanan real-time')

@section('header_actions')
    <a href="{{ route('admin.products.create') }}" class="comic-btn comic-btn-primary px-4 py-2 rounded text-xs">
        + Tambah Produk
    </a>
@endsection

@section('content')
    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="comic-panel p-4 rounded-md bg-volt">
            <p class="text-[11px] font-mono font-bold uppercase">Total Omzet (Aktif)</p>
            <p class="font-comic text-2xl sm:text-3xl mt-1">{{ \App\Models\Product::formatRupiah($totalRevenue) }}</p>
            <p class="text-xs font-bold mt-1">Terkonfirmasi: {{ \App\Models\Product::formatRupiah($paidRevenue) }}</p>
        </div>
        <div class="comic-panel p-4 rounded-md bg-panel">
            <p class="text-[11px] font-mono font-bold uppercase">Total Pesanan</p>
            <p class="font-comic text-3xl mt-1">{{ $totalOrders }}</p>
            <p class="text-xs font-bold text-crimson mt-1">{{ $pendingOrders }} menunggu pembayaran</p>
        </div>
        <div class="comic-panel p-4 rounded-md bg-panel">
            <p class="text-[11px] font-mono font-bold uppercase">Katalog Produk</p>
            <p class="font-comic text-3xl mt-1">{{ $totalProducts }}</p>
            <p class="text-xs font-bold text-neutral-600 mt-1">Dalam {{ $totalCategories }} kategori</p>
        </div>
        <div class="comic-panel p-4 rounded-md bg-panel">
            <p class="text-[11px] font-mono font-bold uppercase">Total Pelanggan</p>
            <p class="font-comic text-3xl mt-1">{{ $totalCustomers }}</p>
            <p class="text-xs font-bold text-neutral-600 mt-1">Member terdaftar aktif</p>
        </div>
    </div>

    {{-- Order Status Breakdown --}}
    <div class="comic-panel p-5 rounded-md space-y-3">
        <h2 class="font-comic text-xl">STATUS PESANAN</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach(\App\Models\Order::STATUSES as $key => $label)
                <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="comic-panel-sm p-3 rounded text-center hover:bg-tone transition-colors">
                    <p class="font-comic text-2xl">{{ $statusCounts[$key] ?? 0 }}</p>
                    <p class="text-[11px] font-extrabold uppercase">{{ $label }}</p>
                </a>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Recent Orders --}}
        <div class="xl:col-span-7 comic-panel p-5 rounded-md space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-comic text-xl">PESANAN TERBARU</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-extrabold underline">Semua →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="border-b-2 border-ink text-left uppercase font-mono">
                            <th class="py-2 pr-3">No. Order</th>
                            <th class="py-2 pr-3">Pelanggan</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @forelse($recentOrders as $order)
                            <tr class="hover:bg-tone/50">
                                <td class="py-2.5 pr-3 font-mono font-bold">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="underline">{{ $order->order_number }}</a>
                                </td>
                                <td class="py-2.5 pr-3 font-semibold">{{ $order->recipient_name }}</td>
                                <td class="py-2.5 pr-3">
                                    <span class="comic-badge {{ $order->statusBadgeColor() }}">{{ $order->statusLabel() }}</span>
                                </td>
                                <td class="py-2.5 text-right font-mono font-bold">{{ \App\Models\Product::formatRupiah($order->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-center text-neutral-500">Belum ada pesanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Low Stock & Top Selling --}}
        <div class="xl:col-span-5 space-y-6">
            <div class="comic-panel p-5 rounded-md space-y-3">
                <h2 class="font-comic text-xl text-crimson">PERINGATAN STOK MENIPIS (≤ 10)</h2>
                <div class="divide-y divide-neutral-200 text-xs">
                    @forelse($lowStockProducts as $prod)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <a href="{{ route('admin.products.edit', $prod) }}" class="font-bold hover:underline truncate">{{ $prod->name }}</a>
                            <span class="comic-badge shrink-0 {{ $prod->stock === 0 ? 'bg-crimson text-white' : 'bg-volt' }}">
                                Stok: {{ $prod->stock }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs font-semibold text-emerald-700 py-2">Semua stok produk dalam kondisi aman!</p>
                    @endforelse
                </div>
            </div>

            <div class="comic-panel p-5 rounded-md space-y-3">
                <h2 class="font-comic text-xl">PRODUK TERLARIS</h2>
                <div class="divide-y divide-neutral-200 text-xs">
                    @foreach($topProducts as $prod)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <span class="font-bold truncate">{{ $prod->name }}</span>
                            <span class="font-mono font-black shrink-0">{{ $prod->sold_count }} terjual</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection

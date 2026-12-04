@extends('layouts.admin')

@section('title', 'Kelola Pesanan — Admin NEURON SHOP')
@section('heading', 'KELOLA PESANAN')
@section('subheading', 'Verifikasi bukti bayar, perbarui status pengiriman, dan input nomor resi')

@section('content')
    <form method="GET" action="{{ route('admin.orders.index') }}" class="comic-panel-sm p-4 rounded-md grid grid-cols-1 sm:grid-cols-3 gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="No. Order, nama penerima, atau email..." class="comic-input rounded text-xs">
        <select name="status" class="comic-input rounded text-xs">
            <option value="">Semua Status</option>
            @foreach(\App\Models\Order::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 comic-btn comic-btn-dark py-2 rounded text-xs">Filter</button>
            <a href="{{ route('admin.orders.index') }}" class="comic-btn comic-btn-white px-3 py-2 rounded text-xs">Reset</a>
        </div>
    </form>

    <div class="comic-panel rounded-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead class="bg-ink text-white uppercase font-mono">
                    <tr>
                        <th class="p-3 text-left">No. Order</th>
                        <th class="p-3 text-left">Pelanggan</th>
                        <th class="p-3 text-left">Pembayaran</th>
                        <th class="p-3 text-center">Status</th>
                        <th class="p-3 text-right">Total</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-neutral-200 bg-panel">
                    @forelse($orders as $order)
                        <tr class="hover:bg-tone/40">
                            <td class="p-3 font-mono font-bold">
                                <p>{{ $order->order_number }}</p>
                                <p class="text-[10px] text-neutral-500">{{ $order->created_at->format('d/m/Y H:i') }}</p>
                            </td>
                            <td class="p-3">
                                <p class="font-extrabold">{{ $order->recipient_name }}</p>
                                <p class="font-mono text-[11px] text-neutral-600">{{ $order->user?->email }}</p>
                            </td>
                            <td class="p-3 uppercase font-mono">
                                {{ $order->payment_method }}
                                @if($order->payment_proof_path)
                                    <span class="block text-[10px] text-emerald-700 font-bold">✓ Ada Bukti</span>
                                @endif
                            </td>
                            <td class="p-3 text-center">
                                <span class="comic-badge {{ $order->statusBadgeColor() }}">{{ $order->statusLabel() }}</span>
                            </td>
                            <td class="p-3 text-right font-mono font-black">{{ \App\Models\Product::formatRupiah($order->total) }}</td>
                            <td class="p-3 text-right">
                                <a href="{{ route('admin.orders.show', $order) }}" class="comic-btn comic-btn-primary px-3 py-1.5 rounded text-[11px]">
                                    Kelola →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center font-bold text-neutral-500">Tidak ada pesanan ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $orders->links() }}</div>
@endsection

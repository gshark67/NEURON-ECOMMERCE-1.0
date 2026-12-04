@extends('layouts.admin')

@section('title', 'Order '.$order->order_number.' — Admin NEURON SHOP')
@section('heading', 'DETAIL PESANAN '.$order->order_number)
@section('subheading', 'Pelanggan: '.$order->recipient_name.' ('.$order->user?->email.')')

@section('header_actions')
    <a href="{{ route('orders.invoice', $order) }}" target="_blank" class="comic-btn comic-btn-white px-3 py-2 rounded text-xs">Cetak Invoice</a>
    <a href="{{ route('admin.orders.index') }}" class="comic-btn comic-btn-dark px-3 py-2 rounded text-xs">← Kembali</a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-5">
            <div class="comic-panel p-5 rounded-md space-y-3">
                <h2 class="font-comic text-xl border-b-2 border-ink pb-2">DAFTAR ITEM</h2>
                <div class="divide-y-2 divide-dashed divide-neutral-300">
                    @foreach($order->items as $item)
                        <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                            <div>
                                <p class="font-extrabold text-sm">{{ $item->product_name }}</p>
                                <p class="font-mono text-neutral-600">{{ $item->product_sku }} • {{ $item->quantity }} × {{ \App\Models\Product::formatRupiah($item->unit_price) }}</p>
                            </div>
                            <span class="font-mono font-black text-sm">{{ \App\Models\Product::formatRupiah($item->line_total) }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="pt-3 border-t-2 border-ink space-y-1 text-xs">
                    <div class="flex justify-between"><span>Subtotal</span><span class="font-mono">{{ \App\Models\Product::formatRupiah($order->subtotal) }}</span></div>
                    <div class="flex justify-between"><span>Ongkos Kirim ({{ strtoupper($order->shipping_method) }})</span><span class="font-mono">{{ \App\Models\Product::formatRupiah($order->shipping_cost) }}</span></div>
                    @if($order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700 font-bold"><span>Diskon ({{ $order->coupon_code }})</span><span class="font-mono">-{{ \App\Models\Product::formatRupiah($order->discount_amount) }}</span></div>
                    @endif
                    <div class="flex justify-between font-comic text-xl pt-1 border-t border-ink"><span>TOTAL</span><span>{{ \App\Models\Product::formatRupiah($order->total) }}</span></div>
                </div>
            </div>

            <div class="comic-panel p-5 rounded-md space-y-2 text-xs">
                <h2 class="font-comic text-xl border-b-2 border-ink pb-2">ALAMAT PENGIRIMAN</h2>
                <p><strong>Penerima:</strong> {{ $order->recipient_name }} ({{ $order->recipient_phone }})</p>
                <p><strong>Alamat:</strong> {{ $order->shipping_address }}, {{ $order->shipping_city }} {{ $order->shipping_postal_code }}</p>
                @if($order->notes)
                    <p><strong>Catatan:</strong> {{ $order->notes }}</p>
                @endif
            </div>
        </div>

        <div class="lg:col-span-5 space-y-5">
            <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="comic-panel p-5 rounded-md space-y-4">
                @csrf
                @method('PATCH')
                <h2 class="font-comic text-xl border-b-2 border-ink pb-2">UPDATE STATUS & RESI</h2>

                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Status Pesanan</label>
                    <select name="status" class="comic-input rounded text-sm">
                        @foreach(\App\Models\Order::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Nomor Resi Kurir</label>
                    <input type="text" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}" placeholder="Contoh: JNE-99887766" class="comic-input rounded text-sm font-mono">
                </div>

                <button type="submit" class="w-full comic-btn comic-btn-primary py-3 rounded text-xs">
                    SIMPAN STATUS PESANAN
                </button>
            </form>

            <div class="comic-panel p-5 rounded-md space-y-3">
                <h2 class="font-comic text-xl border-b-2 border-ink pb-2">BUKTI PEMBAYARAN</h2>
                @if($order->paymentProofUrl())
                    <a href="{{ $order->paymentProofUrl() }}" target="_blank" class="block border-2 border-ink rounded overflow-hidden">
                        <img src="{{ $order->paymentProofUrl() }}" alt="Bukti Bayar" class="w-full max-h-72 object-contain bg-paper">
                    </a>
                @else
                    <p class="text-xs font-semibold text-neutral-600">Pelanggan belum mengunggah bukti pembayaran (metode: {{ strtoupper($order->payment_method) }}).</p>
                @endif
            </div>
        </div>
    </div>
@endsection

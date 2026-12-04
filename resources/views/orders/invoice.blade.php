<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }} — NEURON SHOP</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-paper text-ink p-6">
    <div class="max-w-3xl mx-auto comic-panel p-8 bg-white space-y-6">
        <div class="flex items-start justify-between border-b-3 border-ink pb-4">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/neuron-logo.jpeg') }}" alt="NEURON SHOP" class="w-14 h-14 rounded-full border-2 border-ink object-cover">
                <div>
                    <h1 class="font-comic text-3xl">{{ $storeSettings['store_name'] ?? 'NEURON SHOP' }}</h1>
                    <p class="text-xs font-mono text-neutral-600">OFFICIAL COMIC INVOICE</p>
                </div>
            </div>
            <div class="text-right">
                <p class="font-mono font-black text-base">{{ $order->order_number }}</p>
                <p class="text-xs font-mono">{{ $order->created_at->format('d M Y H:i') }}</p>
                <span class="inline-block mt-1 comic-badge {{ $order->statusBadgeColor() }}">{{ $order->statusLabel() }}</span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6 text-xs">
            <div>
                <p class="font-extrabold uppercase text-neutral-500 mb-1">Tagihan Kepada:</p>
                <p class="font-bold text-sm">{{ $order->recipient_name }}</p>
                <p>{{ $order->recipient_phone }}</p>
                <p>{{ $order->shipping_address }}</p>
                <p>{{ $order->shipping_city }} {{ $order->shipping_postal_code }}</p>
            </div>
            <div class="text-right">
                <p class="font-extrabold uppercase text-neutral-500 mb-1">Metode & Kurir:</p>
                <p class="font-bold uppercase">{{ $order->payment_method }} / {{ $order->shipping_method }}</p>
                @if($order->tracking_number)
                    <p class="font-mono mt-1">Resi: {{ $order->tracking_number }}</p>
                @endif
            </div>
        </div>

        <table class="w-full text-sm border-collapse border-2 border-ink">
            <thead class="bg-ink text-white text-xs uppercase">
                <tr>
                    <th class="p-2.5 text-left">Produk</th>
                    <th class="p-2.5 text-right">Harga</th>
                    <th class="p-2.5 text-center">Qty</th>
                    <th class="p-2.5 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y-2 divide-ink">
                @foreach($order->items as $item)
                    <tr>
                        <td class="p-2.5">
                            <p class="font-bold">{{ $item->product_name }}</p>
                            <p class="text-[11px] font-mono text-neutral-500">{{ $item->product_sku }}</p>
                        </td>
                        <td class="p-2.5 text-right font-mono">{{ \App\Models\Product::formatRupiah($item->unit_price) }}</td>
                        <td class="p-2.5 text-center font-mono">{{ $item->quantity }}</td>
                        <td class="p-2.5 text-right font-mono font-bold">{{ \App\Models\Product::formatRupiah($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="flex justify-end">
            <div class="w-64 space-y-1.5 text-sm">
                <div class="flex justify-between">
                    <span>Subtotal</span>
                    <span class="font-mono">{{ \App\Models\Product::formatRupiah($order->subtotal) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Ongkir</span>
                    <span class="font-mono">{{ \App\Models\Product::formatRupiah($order->shipping_cost) }}</span>
                </div>
                @if($order->discount_amount > 0)
                    <div class="flex justify-between text-emerald-700">
                        <span>Diskon</span>
                        <span class="font-mono">-{{ \App\Models\Product::formatRupiah($order->discount_amount) }}</span>
                    </div>
                @endif
                <div class="flex justify-between border-t-2 border-ink pt-2 font-comic text-xl">
                    <span>TOTAL</span>
                    <span>{{ \App\Models\Product::formatRupiah($order->total) }}</span>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t-2 border-dashed border-neutral-300 flex justify-between items-center no-print">
            <a href="{{ route('orders.show', $order) }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">← Kembali</a>
            <button onclick="window.print()" type="button" class="comic-btn comic-btn-primary px-5 py-2 rounded text-xs">Cetak / Simpan PDF</button>
        </div>
    </div>
</body>
</html>

@extends('layouts.admin')

@section('title', 'Kupon Promo — Admin NEURON SHOP')
@section('heading', 'KUPON & PROMO')
@section('subheading', 'Buat dan kelola kode diskon untuk halaman keranjang & checkout')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <form method="POST" action="{{ route('admin.coupons.store') }}" class="lg:col-span-4 comic-panel p-5 rounded-md space-y-3 h-fit">
            @csrf
            <h2 class="font-comic text-xl border-b-2 border-ink pb-2">+ BUAT KUPON BARU</h2>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Kode Kupon *</label>
                <input type="text" name="code" value="{{ old('code') }}" required placeholder="MANGA25" class="comic-input rounded text-xs uppercase font-mono">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Tipe *</label>
                    <select name="type" class="comic-input rounded text-xs">
                        <option value="percent">Persen (%)</option>
                        <option value="fixed">Nominal (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Nilai *</label>
                    <input type="number" name="value" value="{{ old('value', 10) }}" min="1" required class="comic-input rounded text-xs font-mono">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Min. Belanja</label>
                    <input type="number" name="min_order" value="{{ old('min_order', 100000) }}" min="0" class="comic-input rounded text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Maks. Pakai</label>
                    <input type="number" name="max_uses" value="{{ old('max_uses', 100) }}" min="1" class="comic-input rounded text-xs font-mono">
                </div>
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Berlaku Sampai</label>
                <input type="date" name="expires_at" class="comic-input rounded text-xs">
            </div>
            <button type="submit" class="w-full comic-btn comic-btn-primary py-2.5 rounded text-xs">TAMBAH KUPON</button>
        </form>

        <div class="lg:col-span-8 comic-panel rounded-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead class="bg-ink text-white uppercase font-mono">
                        <tr>
                            <th class="p-3 text-left">Kode</th>
                            <th class="p-3 text-left">Nilai</th>
                            <th class="p-3 text-left">Min Order</th>
                            <th class="p-3 text-center">Dipakai</th>
                            <th class="p-3 text-right">Kelola</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y-2 divide-neutral-200 bg-panel">
                        @foreach($coupons as $coupon)
                            <tr>
                                <td class="p-3 font-mono font-black text-sm">{{ $coupon->code }}</td>
                                <td class="p-3 font-mono">
                                    {{ $coupon->type === 'percent' ? "{$coupon->value}%" : \App\Models\Product::formatRupiah($coupon->value) }}
                                </td>
                                <td class="p-3 font-mono">{{ \App\Models\Product::formatRupiah($coupon->min_order) }}</td>
                                <td class="p-3 text-center font-mono">{{ $coupon->used_count }} / {{ $coupon->max_uses ?? '∞' }}</td>
                                <td class="p-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="code" value="{{ $coupon->code }}">
                                            <input type="hidden" name="type" value="{{ $coupon->type }}">
                                            <input type="hidden" name="value" value="{{ $coupon->value }}">
                                            <input type="hidden" name="min_order" value="{{ $coupon->min_order }}">
                                            <input type="hidden" name="max_uses" value="{{ $coupon->max_uses }}">
                                            <input type="hidden" name="is_active" value="{{ $coupon->is_active ? '0' : '1' }}">
                                            <button type="submit" class="comic-btn {{ $coupon->is_active ? 'comic-btn-primary' : 'comic-btn-white' }} px-2.5 py-1 rounded text-[11px]">
                                                {{ $coupon->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('Hapus kupon {{ $coupon->code }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="comic-btn comic-btn-danger px-2.5 py-1 rounded text-[11px]">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

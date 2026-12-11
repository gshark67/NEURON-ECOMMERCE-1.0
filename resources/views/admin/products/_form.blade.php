@php
    $isEdit = isset($product);
    $initialSpecs = old('spec_keys')
        ? collect(old('spec_keys'))->map(fn ($k, $i) => ['key' => $k, 'val' => old('spec_values')[$i] ?? ''])->values()->all()
        : collect($product->specs ?? ['Garansi' => '1 Tahun NEURON', 'Konektivitas' => 'USB-C'])->map(fn ($v, $k) => ['key' => $k, 'val' => $v])->values()->all();
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6" x-data="{ specs: @js($initialSpecs), previewUrl: null }">
    <div class="lg:col-span-8 space-y-5">
        <div class="comic-panel p-6 rounded-md space-y-4">
            <h2 class="font-comic text-xl border-b-2 border-ink pb-2">INFORMASI UTAMA PRODUK</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Nama Produk *</label>
                    <input type="text" name="name" value="{{ old('name', $product->name ?? '') }}" required class="comic-input rounded text-sm">
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">SKU Unik *</label>
                    <input type="text" name="sku" value="{{ old('sku', $product->sku ?? '') }}" required placeholder="NRN-KB-001" class="comic-input rounded text-sm uppercase">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Kategori *</label>
                    <select name="category_id" required class="comic-input rounded text-sm">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) old('category_id', $product->category_id ?? 0) === $cat->id)>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Badge Komik (Opsional)</label>
                    <input type="text" name="badge" value="{{ old('badge', $product->badge ?? '') }}" placeholder="HOT! / NEW! / LIMITED" class="comic-input rounded text-sm uppercase">
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Ringkasan Singkat</label>
                <input type="text" name="summary" value="{{ old('summary', $product->summary ?? '') }}" maxlength="255" class="comic-input rounded text-sm">
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Deskripsi Lengkap *</label>
                <textarea name="description" rows="5" required class="comic-input rounded text-sm">{{ old('description', $product->description ?? '') }}</textarea>
            </div>
        </div>

        {{-- Dynamic Specs --}}
        <div class="comic-panel p-6 rounded-md space-y-3">
            <div class="flex items-center justify-between border-b-2 border-ink pb-2">
                <h2 class="font-comic text-xl">SPESIFIKASI TEKNIS</h2>
                <button type="button" @click="specs.push({ key: '', val: '' })" class="comic-btn comic-btn-primary px-3 py-1 rounded text-xs">
                    + Tambah Baris
                </button>
            </div>
            <div class="space-y-2">
                <template x-for="(row, index) in specs" :key="index">
                    <div class="flex gap-2 items-center">
                        <input type="text" name="spec_keys[]" x-model="row.key" placeholder="Label (contoh: Switch)" class="comic-input rounded text-xs">
                        <input type="text" name="spec_values[]" x-model="row.val" placeholder="Nilai (contoh: Tactile 55g)" class="comic-input rounded text-xs">
                        <button type="button" @click="specs.splice(index, 1)" class="comic-btn comic-btn-danger px-2.5 py-2 rounded text-xs shrink-0">✕</button>
                    </div>
                </template>
            </div>
        </div>

        {{-- AI Catalog Metadata --}}
        <div class="comic-panel p-6 rounded-md space-y-4 bg-paper">
            <div class="border-b-2 border-ink pb-2">
                <h2 class="font-comic text-xl">METADATA PENCARIAN AI (OPSIONAL)</h2>
                <p class="text-[11px] font-mono text-neutral-600">Otomatis diindeks dari nama/deskripsi/spek jika dikosongkan. Tambahkan sinonim agar AI Groq lebih akurat.</p>
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Kata Kunci / Sinonim AI</label>
                <input type="text" name="ai_keywords" value="{{ old('ai_keywords', $product->ai_keywords ?? '') }}" maxlength="500" placeholder="Contoh: sensor suhu, temperature, kelembaban, arduino, iot" class="comic-input rounded text-xs">
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Ringkasan AI (Tampil Sejajar di Chat)</label>
                <input type="text" name="ai_summary" value="{{ old('ai_summary', $product->ai_summary ?? '') }}" maxlength="500" placeholder="Ringkasan padat 1 kalimat untuk kartu produk di chat AI" class="comic-input rounded text-xs">
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Contoh Kegunaan / Use Case</label>
                <input type="text" name="use_cases" value="{{ old('use_cases', $product->use_cases ?? '') }}" maxlength="500" placeholder="Contoh: Smart Home, Stasiun Cuaca, Robot Penghindar Rintangan" class="comic-input rounded text-xs">
            </div>
        </div>
    </div>

    {{-- Pricing, Stock & Compressed Image Upload --}}
    <div class="lg:col-span-4 space-y-5">
        <div class="comic-panel p-5 rounded-md space-y-4">
            <h2 class="font-comic text-xl border-b-2 border-ink pb-2">HARGA & STOK</h2>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Harga Normal (Rp) *</label>
                <input type="number" name="price" value="{{ old('price', $product->price ?? 250000) }}" min="1000" required class="comic-input rounded text-sm font-mono">
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Harga Promo (Opsional)</label>
                <input type="number" name="sale_price" value="{{ old('sale_price', $product->sale_price ?? '') }}" min="500" class="comic-input rounded text-sm font-mono">
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Stok Tersedia *</label>
                <input type="number" name="stock" value="{{ old('stock', $product->stock ?? 10) }}" min="0" required class="comic-input rounded text-sm font-mono">
            </div>

            <div class="space-y-2 pt-2 text-xs font-extrabold">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true)) class="w-4 h-4 accent-ink">
                    <span>Tampilkan di Katalog (Aktif)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured ?? false)) class="w-4 h-4 accent-ink">
                    <span>Tandai Produk Unggulan</span>
                </label>
            </div>
        </div>

        <div class="comic-panel p-5 rounded-md space-y-4">
            <h2 class="font-comic text-xl border-b-2 border-ink pb-2">GAMBAR (AUTO-KOMPRES)</h2>

            <div class="aspect-[4/3] border-2 border-ink rounded overflow-hidden bg-paper">
                <template x-if="previewUrl">
                    <img :src="previewUrl" alt="Preview" class="w-full h-full object-cover">
                </template>
                <template x-if="!previewUrl">
                    <img src="{{ $isEdit ? $product->imageUrl() : asset('images/neuron-logo.jpeg') }}" alt="Gambar Produk" class="w-full h-full object-cover">
                </template>
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Gambar Utama</label>
                <input
                    type="file"
                    name="image"
                    accept="image/*"
                    @change="previewUrl = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                    class="comic-input rounded text-xs py-1.5"
                >
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Galeri Tambahan (Bisa multi-file)</label>
                <input type="file" name="gallery[]" accept="image/*" multiple class="comic-input rounded text-xs py-1.5">
            </div>

            @if($isEdit && !empty($product->gallery))
                <div class="space-y-2">
                    <p class="text-[11px] font-extrabold uppercase">Centang untuk hapus galeri:</p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach($product->gallery as $gPath)
                            <label class="block border-2 border-ink rounded overflow-hidden cursor-pointer">
                                <img src="{{ \App\Models\Product::resolvePathUrl($gPath) }}" alt="Gallery" class="w-full h-16 object-cover">
                                <div class="bg-tone p-1 text-[10px] font-bold flex items-center gap-1">
                                    <input type="checkbox" name="remove_gallery[]" value="{{ $gPath }}"> Hapus
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <button type="submit" class="w-full comic-btn comic-btn-primary py-3.5 rounded text-sm">
            {{ $isEdit ? 'SIMPAN PERUBAHAN PRODUK' : 'TERBITKAN PRODUK BARU' }}
        </button>
    </div>
</div>

@props(['compact' => false])

<div x-ref="messagesContainer" class="flex-1 overflow-y-auto p-4 space-y-4 bg-halftone">
    {{-- Empty Welcome State --}}
    <template x-if="messages.length === 0 && !loading">
        <div class="comic-panel-sm p-4 rounded-md bg-panel space-y-3">
            <div class="flex items-center gap-2.5">
                <span class="px-2 py-0.5 comic-accent-bg border-2 border-ink font-comic text-xs">NEURON AI</span>
                <span class="text-xs font-mono font-bold text-neutral-600">Powered by Groq + Smart Catalog</span>
            </div>
            <p class="text-xs sm:text-sm font-semibold text-neutral-800 leading-relaxed">
                Halo! Tanya saya soal komponen elektronika, mikrokontroler ESP32, sensor suhu/jarak, stok, harga, atau promo. Saya akan tampilkan produknya lengkap dengan gambar, harga, dan link langsung!
            </p>
            <div class="flex flex-wrap gap-1.5 pt-1">
                <button type="button" @click="send('Ada mikrokontroler ESP32 dengan WiFi dan Bluetooth?')" class="comic-btn comic-btn-white px-2.5 py-1 rounded text-[11px] normal-case">
                    ESP32 WiFi & BLE?
                </button>
                <button type="button" @click="send('Carikan sensor suhu atau sensor jarak yang ready stok')" class="comic-btn comic-btn-white px-2.5 py-1 rounded text-[11px] normal-case">
                    Sensor suhu & jarak
                </button>
                <button type="button" @click="send('Tampilkan semua produk dan promo kupon yang aktif')" class="comic-btn comic-btn-primary px-2.5 py-1 rounded text-[11px] normal-case">
                    Lihat katalog & promo
                </button>
            </div>
        </div>
    </template>

    {{-- Conversation Stream --}}
    <template x-for="msg in messages" :key="msg.id">
        <div class="flex flex-col gap-2" :class="msg.role === 'user' ? 'items-end' : 'items-start'">
            <div
                class="rounded-md px-3.5 py-2.5 border-2 border-ink shadow-[3px_3px_0px_#09090b] text-xs sm:text-sm leading-relaxed"
                :class="msg.role === 'user'
                    ? 'bg-ink text-white max-w-[85%]'
                    : 'bg-panel text-ink w-full max-w-full'"
            >
                <div class="flex items-center justify-between gap-3 mb-1 text-[10px] font-mono opacity-75">
                    <span class="font-bold uppercase" x-text="msg.role === 'user' ? 'KAMU' : 'NEURON AI'"></span>
                    <span x-text="msg.created_at || ''"></span>
                </div>

                <div class="break-words" x-html="formatMessageText(msg.content)"></div>

                {{-- Aligned Product Cards (Image + Text + Link Sejajar) --}}
                <template x-if="msg.role === 'assistant' && Array.isArray(msg.products) && msg.products.length > 0">
                    <div class="mt-3 pt-3 border-t-2 border-dashed border-neutral-300 space-y-2.5">
                        <template x-for="product in msg.products" :key="product.id">
                            <div class="border-2 border-ink rounded-md bg-paper p-2.5 shadow-[2px_2px_0px_#09090b] flex items-center gap-3">
                                {{-- Aligned Left: Thumbnail Image Link --}}
                                <a
                                    :href="product.product_url"
                                    class="{{ $compact ? 'w-14 h-14' : 'w-16 h-16 sm:w-20 sm:h-20' }} shrink-0 border-2 border-ink rounded bg-white overflow-hidden block group"
                                >
                                    <img
                                        :src="product.image_url"
                                        :alt="product.name"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform"
                                        loading="lazy"
                                    >
                                </a>

                                {{-- Aligned Center: Category + Linked Title + Summary + Price --}}
                                <div class="min-w-0 flex-1 flex flex-col justify-center gap-0.5">
                                    <div class="flex flex-wrap items-center gap-1 text-[10px] font-mono">
                                        <span class="px-1.5 py-0.5 bg-tone border border-ink font-bold uppercase truncate max-w-[115px]" x-text="product.category_name"></span>
                                        <span class="text-neutral-600 font-bold hidden sm:inline" x-text="product.sku"></span>
                                        <span
                                            class="px-1.5 py-0.5 border border-ink font-bold"
                                            :class="product.stock > 0 ? 'bg-emerald-ink text-ink' : 'bg-crimson text-white'"
                                            x-text="product.stock > 0 ? 'STOK ' + product.stock : 'HABIS'"
                                        ></span>
                                    </div>

                                    <a
                                        :href="product.product_url"
                                        class="font-extrabold text-xs sm:text-sm text-ink hover:underline leading-snug line-clamp-1"
                                        x-text="product.name"
                                    ></a>

                                    <p class="text-[11px] text-neutral-700 leading-snug line-clamp-2" x-text="product.short_description"></p>

                                    <div class="flex items-baseline gap-2 pt-0.5">
                                        <span class="font-comic text-sm sm:text-base text-ink" x-text="product.formatted_price"></span>
                                        <template x-if="product.original_formatted_price">
                                            <span class="text-[10px] font-mono line-through text-neutral-500" x-text="product.original_formatted_price"></span>
                                        </template>
                                    </div>
                                </div>

                                {{-- Aligned Right: Direct Link & Quick Add --}}
                                <div class="shrink-0 flex flex-col items-stretch justify-center gap-1.5">
                                    <a
                                        :href="product.product_url"
                                        class="comic-btn comic-btn-white px-2.5 py-1.5 rounded text-[10px] text-center whitespace-nowrap"
                                    >
                                        LIHAT →
                                    </a>
                                    <button
                                        type="button"
                                        @click="addToCart(product)"
                                        :disabled="product.stock < 1"
                                        :title="product.stock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis'"
                                        :aria-label="product.stock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis'"
                                        class="comic-btn comic-btn-primary px-2.5 py-1.5 rounded flex items-center justify-center"
                                    >
                                        <template x-if="cartFeedbackId === product.id">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </template>
                                        <template x-if="cartFeedbackId !== product.id">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v4m-2-2h4" />
                                            </svg>
                                        </template>
                                        <span class="sr-only">Tambah ke Keranjang</span>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </template>

    {{-- Typing Indicator --}}
    <div x-show="loading" x-cloak class="flex items-start">
        <div class="comic-panel-sm px-3.5 py-2 rounded-md bg-panel text-xs font-mono font-bold flex items-center gap-2">
            <span class="inline-block w-2 h-2 rounded-full bg-ink animate-ping"></span>
            <span>NEURON AI sedang mencari di katalog...</span>
        </div>
    </div>

    {{-- Error Notice --}}
    <div x-show="errorMessage" x-cloak class="comic-panel-sm bg-crimson text-white px-3 py-2 rounded text-xs font-bold" x-text="errorMessage"></div>
</div>

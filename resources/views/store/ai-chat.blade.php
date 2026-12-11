@extends('layouts.app')

@section('title', 'NEURON AI Assistant — '.($storeSettings['store_name'] ?? 'NEURON SHOP'))

@section('content')
<div
    class="max-w-5xl mx-auto px-4 pt-6 space-y-6"
    x-data="neuronAiChat({
        startOpen: true,
        autoLoad: false,
        initialMessages: @js($initialMessages),
        historyUrl: '{{ route('ai-chat.history') }}',
        messageUrl: '{{ route('ai-chat.message') }}',
        resetUrl: '{{ route('ai-chat.reset') }}',
        cartUrl: '{{ route('cart.store') }}'
    })"
>
    {{-- Page Header --}}
    <section class="comic-panel p-5 sm:p-6 rounded-lg bg-panel flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="comic-badge comic-accent-bg">GROQ AI + PYTHON</span>
                <span class="comic-badge bg-ink text-white">SMART CATALOG</span>
            </div>
            <h1 class="font-comic text-3xl sm:text-4xl">NEURON AI SHOPPING ASSISTANT</h1>
            <p class="text-xs sm:text-sm text-neutral-700 font-medium">
                Cari komponen elektronika, bandingkan spesifikasi, cek stok & promo dengan tampilan produk sejajar (gambar, link, dan detail harga).
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('catalog.index') }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">
                ← Katalog
            </a>
            <button type="button" @click="resetChat()" class="comic-btn comic-btn-dark px-4 py-2 rounded text-xs">
                + Chat Baru
            </button>
        </div>
    </section>

    {{-- Main Chat Panel --}}
    <section class="comic-panel-lg rounded-lg overflow-hidden flex flex-col h-[68vh] min-h-[460px] max-h-[720px] bg-paper">
        <x-ai-chat-messages :compact="false" />

        {{-- Quick Prompts Strip --}}
        <div class="px-4 py-2 bg-tone border-t-2 border-ink flex items-center gap-2 overflow-x-auto shrink-0">
            <span class="text-[10px] font-mono font-extrabold uppercase shrink-0">Coba Tanya:</span>
            <button type="button" @click="send('Rekomendasi mikrokontroler ESP32 terbaik untuk proyek IoT')" class="px-2.5 py-1 bg-white border border-ink rounded text-[11px] font-bold hover:bg-volt whitespace-nowrap cursor-pointer">
                ESP32 untuk IoT
            </button>
            <button type="button" @click="send('Ada sensor suhu dan kelembaban atau sensor jarak?')" class="px-2.5 py-1 bg-white border border-ink rounded text-[11px] font-bold hover:bg-volt whitespace-nowrap cursor-pointer">
                Sensor suhu & jarak
            </button>
            <button type="button" @click="send('Apa saja kode kupon promo yang bisa dipakai hari ini?')" class="px-2.5 py-1 bg-white border border-ink rounded text-[11px] font-bold hover:bg-volt whitespace-nowrap cursor-pointer">
                Info promo kupon
            </button>
        </div>

        {{-- Input Bar --}}
        <form @submit.prevent="send()" class="p-3 sm:p-4 bg-panel border-t-3 border-ink flex items-center gap-2.5 shrink-0">
            <input
                type="text"
                x-model="input"
                maxlength="1000"
                placeholder="Ketik pertanyaan tentang produk, sensor, mikrokontroler, stok, atau promo..."
                class="comic-input flex-1 min-w-0 rounded text-sm"
            >
            <button
                type="submit"
                :disabled="loading || !input.trim()"
                class="comic-btn comic-btn-primary px-5 py-2.5 rounded text-xs sm:text-sm shrink-0"
            >
                KIRIM →
            </button>
        </form>
    </section>
</div>
@endsection

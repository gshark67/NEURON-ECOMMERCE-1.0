<div
    x-data="neuronAiChat({
        startOpen: false,
        autoLoad: true,
        initialMessages: [],
        historyUrl: '{{ route('ai-chat.history') }}',
        messageUrl: '{{ route('ai-chat.message') }}',
        resetUrl: '{{ route('ai-chat.reset') }}',
        cartUrl: '{{ route('cart.store') }}'
    })"
    class="fixed bottom-24 md:bottom-5 right-4 z-40 no-print"
>
    {{-- Floating Chat Drawer --}}
    <div
        x-show="open"
        x-transition
        x-cloak
        class="mb-3 w-[calc(100vw-2rem)] sm:w-[440px] h-[72vh] max-h-[600px] comic-panel-lg rounded-lg overflow-hidden flex flex-col bg-paper"
    >
        {{-- Header --}}
        <div class="bg-ink text-white px-4 py-3 border-b-3 border-ink flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <span class="px-2 py-0.5 comic-accent-bg border border-white text-[10px] font-comic shrink-0">AI</span>
                <div class="min-w-0">
                    <p class="font-comic text-base leading-none text-volt truncate">NEURON AI ASSISTANT</p>
                    <p class="text-[10px] font-mono text-neutral-300 truncate">Groq • Pencarian Katalog Otomatis</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <a href="{{ route('ai-chat.index') }}" title="Buka Layar Penuh" class="px-2 py-1 bg-white text-ink border border-white rounded text-[10px] font-extrabold hover:bg-volt">
                    FULL
                </a>
                <button type="button" @click="resetChat()" title="Chat Baru" class="px-2 py-1 bg-neutral-800 text-white border border-neutral-600 rounded text-[10px] font-bold hover:bg-neutral-700 cursor-pointer">
                    RESET
                </button>
                <button type="button" @click="toggleOpen(false)" aria-label="Tutup chat AI" class="px-2 py-1 text-sm font-black hover:text-volt cursor-pointer">
                    ✕
                </button>
            </div>
        </div>

        {{-- Messages --}}
        <x-ai-chat-messages :compact="true" />

        {{-- Input Form --}}
        <form @submit.prevent="send()" class="p-3 bg-panel border-t-3 border-ink flex items-center gap-2 shrink-0">
            <input
                type="text"
                x-model="input"
                maxlength="1000"
                placeholder="Tanya produk, spek, harga, promo..."
                class="comic-input flex-1 min-w-0 rounded text-xs sm:text-sm py-2"
            >
            <button
                type="submit"
                :disabled="loading || !input.trim()"
                class="comic-btn comic-btn-primary px-3.5 py-2 rounded text-xs shrink-0"
            >
                KIRIM
            </button>
        </form>
    </div>

    {{-- Floating Trigger Button --}}
    <button
        type="button"
        @click="toggleOpen()"
        class="comic-btn comic-btn-primary px-4 py-3 rounded-full text-xs sm:text-sm ml-auto flex items-center gap-2"
    >
        <span class="inline-block w-2.5 h-2.5 rounded-full bg-ink animate-pulse"></span>
        <span class="font-comic tracking-wider" x-text="open ? 'TUTUP AI' : 'TANYA AI'"></span>
    </button>
</div>

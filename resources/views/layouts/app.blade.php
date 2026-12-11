<!DOCTYPE html>
<html lang="id" data-accent="{{ auth()->user()?->ink_accent ?? 'amber' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($storeSettings['store_name'] ?? 'NEURON SHOP').' — Catalog kebutuhan Elektronika')</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-paper text-ink pb-24 md:pb-0">
    {{-- Promo Ticker --}}
    @if(!empty($storeSettings['promo_ticker']))
        <div class="bg-ink text-white border-b-3 border-ink py-1.5 px-3 text-center text-xs font-extrabold tracking-wider uppercase no-print">
            <span class="inline-block px-2 py-0.5 mr-2 comic-accent-bg border border-white text-[10px]">FLASH!</span>
            <span>{{ $storeSettings['promo_ticker'] }}</span>
        </div>
    @endif

    {{-- Top Navbar --}}
    <header class="sticky top-0 z-40 bg-panel border-b-3 border-ink no-print">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
            {{-- Brand Logo --}}
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0 group">
                <div class="w-11 h-11 rounded-full overflow-hidden border-3 border-ink shadow-[3px_3px_0px_#09090b] bg-white group-hover:rotate-[-4deg] transition-transform">
                    <img src="{{ asset('images/neuron-logo.jpeg') }}" alt="NEURON SHOP" class="w-full h-full object-cover">
                </div>
                <div class="leading-none">
                    <span class="font-comic text-xl sm:text-2xl tracking-wide block">{{ $storeSettings['store_name'] ?? 'NEURON SHOP' }}</span>
                    <span class="text-[10px] font-mono font-bold uppercase tracking-widest text-neutral-600 hidden sm:block">KOMPONEN ELEKTRONIKA</span>
                </div>
            </a>

            {{-- Live Search Bar (Desktop & Tablet) --}}
            <div
                x-data="liveCatalogSearch('{{ route('catalog.search') }}', '{{ route('catalog.index') }}')"
                @click.outside="open = false"
                class="relative flex-1 max-w-md hidden md:block"
            >
                <form @submit.prevent="submitSearch()" class="flex items-center">
                    <input
                        type="search"
                        x-model="query"
                        @input="search()"
                        @focus="if (results.length > 0) open = true"
                        placeholder="Cari keyboard, cyberdeck, SKU..."
                        aria-label="Cari produk"
                        class="comic-input min-w-0 flex-1 h-10 rounded-l-md py-2 pr-3 text-sm"
                    >
                    <button type="submit" class="comic-btn comic-btn-primary h-10 px-4 py-2 rounded-r-md text-xs shrink-0 -ml-[2.5px]">
                        CARI!
                    </button>
                </form>

                {{-- Live Search Dropdown --}}
                <div
                    x-show="open"
                    x-transition
                    x-cloak
                    class="absolute left-0 right-0 mt-2 comic-panel rounded-md overflow-hidden z-50 max-h-96 overflow-y-auto"
                >
                    <div x-show="loading" class="p-4 text-xs font-mono font-bold uppercase text-center">
                        Memindai katalog...
                    </div>
                    <template x-if="!loading && results.length === 0 && query.trim().length >= 2">
                        <div class="p-4 text-sm font-semibold text-center text-neutral-600">
                            Tidak ada produk untuk "<span x-text="query"></span>".
                        </div>
                    </template>
                    <template x-for="item in results" :key="item.id">
                        <a :href="item.url" class="flex items-center gap-3 p-2.5 border-b-2 border-ink last:border-b-0 hover:bg-tone transition-colors">
                            <img :src="item.image" :alt="item.name" class="w-12 h-12 object-cover border-2 border-ink bg-paper shrink-0">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-extrabold truncate" x-text="item.name"></p>
                                <p class="text-[11px] font-mono text-neutral-600">
                                    <span x-text="item.category"></span> • <span x-text="item.sku"></span>
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-xs font-black" x-text="item.price"></p>
                                <span class="text-[10px] font-mono px-1.5 py-0.5 border border-ink" :class="item.stock > 0 ? 'bg-emerald-ink' : 'bg-crimson text-white'" x-text="item.stock > 0 ? 'STOK ' + item.stock : 'HABIS'"></span>
                            </div>
                        </a>
                    </template>
                </div>
            </div>

            {{-- Desktop Nav & Actions --}}
            <nav class="hidden md:flex items-center gap-2 sm:gap-3">
                <a href="{{ route('catalog.index') }}" class="hidden lg:inline-flex comic-btn comic-btn-white px-3 py-2 rounded-md text-xs">
                    Katalog
                </a>
                <a href="{{ route('catalog.index', ['promo' => 1]) }}" class="hidden lg:inline-flex comic-btn comic-btn-white px-3 py-2 rounded-md text-xs">
                    Promo
                </a>
                <a href="{{ route('ai-chat.index') }}" class="inline-flex comic-btn {{ request()->routeIs('ai-chat.*') ? 'comic-btn-dark' : 'comic-btn-white' }} px-3 py-2 rounded-md text-xs">
                    ⚡ AI Chat
                </a>

                @auth
                    <a href="{{ route('wishlist.index') }}" class="hidden sm:inline-flex comic-btn comic-btn-white px-3 py-2 rounded-md text-xs relative" title="Wishlist">
                        <span>♥</span>
                        <span class="hidden xl:inline">Wishlist</span>
                        @if(count($globalWishlistIds) > 0)
                            <span class="px-1.5 py-0.5 text-[10px] bg-crimson text-white border border-ink rounded-full">{{ count($globalWishlistIds) }}</span>
                        @endif
                    </a>
                @endauth

                <a href="{{ route('cart.index') }}" class="comic-btn comic-btn-primary px-3 py-2 rounded-md text-xs relative">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span class="hidden sm:inline">Keranjang</span>
                    <span class="px-1.5 py-0.5 text-[10px] bg-ink text-white rounded-full font-mono" data-cart-count>{{ $globalCartCount }}</span>
                </a>

                @auth
                    <div x-data="{ menu: false }" @click.outside="menu = false" class="relative">
                        <button @click="menu = !menu" type="button" class="flex items-center gap-2 p-1 rounded-full bg-white hover:bg-tone transition-colors cursor-pointer">
                            <div class="w-9 h-9 rounded-full overflow-hidden flex items-center justify-center bg-ink text-white font-comic text-sm {{ auth()->user()->frameClass() }}">
                                @if(auth()->user()->avatarUrl())
                                    <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->name }}" class="w-full h-full object-cover">
                                @else
                                    {{ auth()->user()->initials() }}
                                @endif
                            </div>
                        </button>

                        <div x-show="menu" x-transition x-cloak class="absolute right-0 mt-2 w-56 comic-panel rounded-md overflow-hidden z-50">
                            <div class="p-3 bg-tone border-b-2 border-ink">
                                <p class="font-extrabold text-sm truncate">{{ auth()->user()->name }}</p>
                                <p class="text-[11px] font-mono text-neutral-600 truncate">{{ auth()->user()->email }}</p>
                            </div>
                            <div class="p-1.5 flex flex-col gap-1 text-xs font-bold">
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 rounded comic-accent-bg border-2 border-ink hover:opacity-90">
                                        ⚡ Dashboard Admin
                                    </a>
                                @endif
                                <a href="{{ route('account.edit') }}" class="px-3 py-2 rounded hover:bg-tone">Kustomisasi Akun</a>
                                <a href="{{ route('orders.index') }}" class="px-3 py-2 rounded hover:bg-tone">Pesanan Saya</a>
                                <a href="{{ route('wishlist.index') }}" class="px-3 py-2 rounded hover:bg-tone">Wishlist</a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-3 py-2 rounded text-crimson hover:bg-red-50 cursor-pointer">
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="comic-btn comic-btn-dark px-3 py-2 rounded-md text-xs">
                        Masuk
                    </a>
                @endauth
            </nav>
        </div>

        {{-- Mobile Search Strip --}}
        <div
            x-data="liveCatalogSearch('{{ route('catalog.search') }}', '{{ route('catalog.index') }}')"
            @click.outside="open = false"
            class="px-4 pb-3 md:hidden relative"
        >
            <form @submit.prevent="submitSearch()" class="flex">
                <input
                    type="search"
                    x-model="query"
                    @input="search()"
                    placeholder="Cari produk/hardware..."
                    aria-label="Cari produk mobile"
                    class="comic-input min-w-0 flex-1 h-10 rounded-l-md py-1.5 text-sm"
                >
                <button type="submit" class="comic-btn comic-btn-primary h-10 px-3 py-1.5 rounded-r-md text-xs -ml-[2.5px]">CARI</button>
            </form>
            <div x-show="open" x-transition x-cloak class="absolute left-4 right-4 mt-1 comic-panel rounded-md overflow-hidden z-50 max-h-72 overflow-y-auto">
                <template x-for="item in results" :key="item.id">
                    <a :href="item.url" class="flex items-center gap-2.5 p-2 border-b border-ink last:border-b-0 bg-white">
                        <img :src="item.image" :alt="item.name" class="w-10 h-10 object-cover border border-ink">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold truncate" x-text="item.name"></p>
                            <p class="text-[11px] font-mono" x-text="item.price"></p>
                        </div>
                    </a>
                </template>
            </div>
        </div>
    </header>

    {{-- Flash Notifications --}}
    <div class="max-w-7xl w-full mx-auto px-4 mt-4 space-y-2 no-print">
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="comic-panel-sm bg-emerald-ink px-4 py-3 rounded-md flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-sm font-extrabold">
                    <span class="px-2 py-0.5 bg-ink text-white text-xs font-comic">BOOM!</span>
                    <span>{{ session('success') }}</span>
                </div>
                <button @click="show = false" type="button" class="font-black text-sm px-2 cursor-pointer">✕</button>
            </div>
        @endif

        @if(session('error'))
            <div x-data="{ show: true }" x-show="show" class="comic-panel-sm bg-crimson text-white px-4 py-3 rounded-md flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-sm font-extrabold">
                    <span class="px-2 py-0.5 bg-ink text-volt text-xs font-comic">ALERT!</span>
                    <span>{{ session('error') }}</span>
                </div>
                <button @click="show = false" type="button" class="font-black text-sm px-2 cursor-pointer">✕</button>
            </div>
        @endif

        @if($errors->any())
            <div class="comic-panel-sm bg-amber-100 px-4 py-3 rounded-md">
                <p class="font-extrabold text-xs uppercase tracking-wider text-crimson mb-1">Periksa input berikut:</p>
                <ul class="list-disc list-inside text-xs font-semibold space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    {{-- Main Content --}}
    <main class="flex-1 w-full">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="mt-14 bg-ink text-white border-t-4 border-ink no-print">
        <div class="max-w-7xl mx-auto px-4 py-10 grid grid-cols-1 md:grid-cols-3 gap-8">
            <div>
                <div class="flex items-center gap-3 mb-3">
                    <img src="{{ asset('images/neuron-logo.jpeg') }}" alt="NEURON SHOP" class="w-12 h-12 rounded-full border-2 border-white object-cover">
                    <div>
                        <h3 class="font-comic text-2xl text-volt">{{ $storeSettings['store_name'] ?? 'NEURON SHOP' }}</h3>
                        <p class="text-xs font-mono text-neutral-300">{{ $storeSettings['store_tagline'] ?? 'Manga Inked Hardware Catalog' }}</p>
                    </div>
                </div>
                <p class="text-xs text-neutral-300 leading-relaxed">
                    E-commerce katalog IOT,Sensor,Modul,Komponen Elektronika.
                </p>
            </div>

            <div>
                <h4 class="font-comic text-lg text-volt mb-3">NAVIGASI KATALOG</h4>
                <ul class="space-y-2 text-xs font-semibold text-neutral-200">
                    <li><a href="{{ route('home') }}" class="hover:text-volt">Beranda Utama</a></li>
                    <li><a href="{{ route('catalog.index') }}" class="hover:text-volt">Semua Produk</a></li>
                    <li><a href="{{ route('catalog.index', ['promo' => 1]) }}" class="hover:text-volt">Promo & Diskon</a></li>
                    <li><a href="{{ route('ai-chat.index') }}" class="hover:text-volt">NEURON AI Assistant</a></li>
                    <li><a href="{{ route('cart.index') }}" class="hover:text-volt">Keranjang Belanja</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-comic text-lg text-volt mb-3">AKUN & DUKUNGAN</h4>
                <ul class="space-y-2 text-xs font-semibold text-neutral-200">
                    @auth
                        <li><a href="{{ route('account.edit') }}" class="hover:text-volt">Kustomisasi Akun & Avatar</a></li>
                        <li><a href="{{ route('orders.index') }}" class="hover:text-volt">Riwayat & Lacak Pesanan</a></li>
                        <li><a href="{{ route('wishlist.index') }}" class="hover:text-volt">Wishlist Tersimpan</a></li>
                        @if(auth()->user()->isAdmin())
                            <li><a href="{{ route('admin.dashboard') }}" class="text-volt hover:underline">Masuk Dashboard Admin</a></li>
                        @endif
                    @else
                        <li><a href="{{ route('login') }}" class="hover:text-volt">Masuk Akun</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-volt">Daftar Member Baru</a></li>
                    @endauth
                    @if(!empty($storeSettings['whatsapp_number']))
                        <li>
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $storeSettings['whatsapp_number']) }}" target="_blank" rel="noopener" class="inline-block mt-1 px-3 py-1.5 bg-emerald-ink text-ink font-extrabold border-2 border-white rounded">
                                Chat CS WhatsApp
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="border-t border-neutral-800 py-4 px-4 text-center text-[11px] font-mono text-neutral-400">
            © {{ date('Y') }} {{ $storeSettings['store_name'] ?? 'NEURON SHOP' }} — Built with Laravel, Tailwind CSS & Alpine.js.
        </div>
    </footer>

    {{-- Mobile Floating Rounded Bottom Navigation --}}
    <div class="fixed bottom-3 inset-x-3 z-40 md:hidden no-print pointer-events-none">
        <nav aria-label="Navigasi Mobile" class="pointer-events-auto max-w-md mx-auto bg-panel/95 backdrop-blur-sm border-3 border-ink shadow-[5px_5px_0px_#09090b] rounded-2xl grid grid-cols-5 p-1.5 gap-1">
            <a href="{{ route('home') }}" class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl border-2 transition-colors {{ request()->routeIs('home') ? 'comic-accent-bg border-ink shadow-[2px_2px_0px_#09090b]' : 'border-transparent text-ink hover:bg-tone' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" />
                </svg>
                <span class="text-[9px] font-extrabold uppercase tracking-tight leading-none">Beranda</span>
            </a>

            <a href="{{ route('catalog.index') }}" class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl border-2 transition-colors {{ request()->routeIs('catalog.*') ? 'comic-accent-bg border-ink shadow-[2px_2px_0px_#09090b]' : 'border-transparent text-ink hover:bg-tone' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 0h6v6h-6v-6z" />
                </svg>
                <span class="text-[9px] font-extrabold uppercase tracking-tight leading-none">Katalog</span>
            </a>

            <a href="{{ route('cart.index') }}" class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl border-2 transition-colors relative {{ request()->routeIs('cart.*') ? 'comic-accent-bg border-ink shadow-[2px_2px_0px_#09090b]' : 'border-transparent text-ink hover:bg-tone' }}">
                <div class="relative">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span class="absolute -top-1.5 -right-2.5 min-w-[16px] h-4 px-1 flex items-center justify-center rounded-full bg-ink text-white text-[9px] font-mono font-bold border border-white" data-cart-count>{{ $globalCartCount }}</span>
                </div>
                <span class="text-[9px] font-extrabold uppercase tracking-tight leading-none">Keranjang</span>
            </a>

            <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl border-2 transition-colors {{ request()->routeIs('orders.*') ? 'comic-accent-bg border-ink shadow-[2px_2px_0px_#09090b]' : 'border-transparent text-ink hover:bg-tone' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 7h6m-6 4h4" />
                </svg>
                <span class="text-[9px] font-extrabold uppercase tracking-tight leading-none">Pesanan</span>
            </a>

            <a href="{{ auth()->check() ? route('account.edit') : route('login') }}" class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-xl border-2 transition-colors {{ request()->routeIs('account.*') ? 'comic-accent-bg border-ink shadow-[2px_2px_0px_#09090b]' : 'border-transparent text-ink hover:bg-tone' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span class="text-[9px] font-extrabold uppercase tracking-tight leading-none">Akun</span>
            </a>
        </nav>
    </div>

    @unless(request()->routeIs('ai-chat.*'))
        <x-ai-chat-widget />
    @endunless
</body>
</html>

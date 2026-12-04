<!DOCTYPE html>
<html lang="id" data-accent="{{ auth()->user()?->ink_accent ?? 'amber' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel — NEURON SHOP')</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper text-ink" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Mobile Header --}}
        <header class="lg:hidden bg-ink text-white border-b-3 border-ink px-4 py-3 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                <img src="{{ asset('images/neuron-logo.jpeg') }}" alt="NEURON SHOP" class="w-8 h-8 rounded-full border-2 border-volt object-cover">
                <span class="font-comic text-lg text-volt">ADMIN PANEL</span>
            </a>
            <button @click="sidebarOpen = !sidebarOpen" type="button" class="comic-btn comic-btn-primary px-3 py-1.5 text-xs rounded">
                MENU
            </button>
        </header>

        {{-- Sidebar --}}
        <aside
            :class="sidebarOpen ? 'block' : 'hidden lg:block'"
            class="w-full lg:w-64 bg-ink text-white border-b-3 lg:border-b-0 lg:border-r-4 border-ink shrink-0 flex flex-col justify-between"
        >
            <div>
                <div class="p-5 border-b-2 border-neutral-800 hidden lg:flex items-center gap-3">
                    <img src="{{ asset('images/neuron-logo.jpeg') }}" alt="NEURON SHOP" class="w-11 h-11 rounded-full border-2 border-volt object-cover">
                    <div>
                        <p class="font-comic text-xl text-volt leading-none">NEURON</p>
                        <p class="text-[10px] font-mono text-neutral-300 uppercase tracking-widest">Admin HQ</p>
                    </div>
                </div>

                @php
                    $navLinks = [
                        ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'label' => 'Dashboard Overview'],
                        ['route' => 'admin.products.index', 'match' => 'admin.products.*', 'label' => 'Produk Katalog'],
                        ['route' => 'admin.categories.index', 'match' => 'admin.categories.*', 'label' => 'Kategori Produk'],
                        ['route' => 'admin.orders.index', 'match' => 'admin.orders.*', 'label' => 'Kelola Pesanan'],
                        ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'label' => 'Pengguna & Role'],
                        ['route' => 'admin.coupons.index', 'match' => 'admin.coupons.*', 'label' => 'Kupon Promo'],
                        ['route' => 'admin.settings.edit', 'match' => 'admin.settings.*', 'label' => 'Pengaturan Toko'],
                    ];
                @endphp

                <nav class="p-3 space-y-1.5 text-xs font-extrabold uppercase tracking-wide">
                    @foreach($navLinks as $link)
                        <a
                            href="{{ route($link['route']) }}"
                            class="block px-3.5 py-2.5 rounded border-2 transition-colors {{ request()->routeIs($link['match']) ? 'bg-volt text-ink border-white shadow-[3px_3px_0px_#ffffff]' : 'border-transparent text-neutral-200 hover:bg-neutral-800 hover:border-neutral-600' }}"
                        >
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="p-4 border-t-2 border-neutral-800 space-y-2">
                <a href="{{ route('home') }}" class="block text-center px-3 py-2 rounded bg-white text-ink text-xs font-extrabold uppercase hover:bg-volt transition-colors">
                    ← Lihat Toko
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full px-3 py-2 rounded bg-crimson text-white text-xs font-extrabold uppercase cursor-pointer hover:opacity-90">
                        Keluar Admin
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Admin Area --}}
        <div class="flex-1 min-w-0 flex flex-col">
            <div class="bg-panel border-b-3 border-ink px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="font-comic text-2xl sm:text-3xl tracking-wide">@yield('heading', 'DASHBOARD')</h1>
                    <p class="text-xs font-mono text-neutral-600">@yield('subheading', 'Kontrol penuh katalog dan transaksi NEURON SHOP')</p>
                </div>
                <div class="flex items-center gap-3">
                    @yield('header_actions')
                    <a href="{{ route('account.edit') }}" class="flex items-center gap-2 px-3 py-1.5 comic-panel-sm rounded text-xs font-bold">
                        <span>{{ auth()->user()->name }}</span>
                    </a>
                </div>
            </div>

            <div class="p-4 sm:p-6 space-y-5 flex-1">
                @if(session('success'))
                    <div class="comic-panel-sm bg-emerald-ink px-4 py-3 rounded font-extrabold text-sm">
                        ✓ {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="comic-panel-sm bg-crimson text-white px-4 py-3 rounded font-extrabold text-sm">
                        ✕ {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="comic-panel-sm bg-amber-100 px-4 py-3 rounded">
                        <ul class="list-disc list-inside text-xs font-bold text-crimson space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>

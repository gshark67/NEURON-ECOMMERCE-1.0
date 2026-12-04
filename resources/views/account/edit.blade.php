@extends('layouts.app')

@section('title', 'Kustomisasi Akun — NEURON SHOP')

@section('content')
<div class="max-w-6xl mx-auto px-4 pt-6 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="comic-badge comic-accent-bg mb-1">CHARACTER SHEET</span>
            <h1 class="font-comic text-3xl sm:text-4xl">KUSTOMISASI AKUN & PROFIL</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('orders.index') }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">
                Pesanan Saya ({{ $ordersCount }})
            </a>
            <a href="{{ route('wishlist.index') }}" class="comic-btn comic-btn-white px-4 py-2 rounded text-xs">
                Wishlist ({{ $wishlistCount }})
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Avatar & Quick Stats --}}
        <div class="lg:col-span-4 space-y-6">
            <div class="comic-panel p-6 rounded-lg space-y-4 text-center bg-halftone" x-data="{ preview: null }">
                <div class="mx-auto w-28 h-28 rounded-full overflow-hidden flex items-center justify-center bg-ink text-white font-comic text-3xl {{ $user->frameClass() }}">
                    <template x-if="preview">
                        <img :src="preview" alt="Preview Avatar" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!preview">
                        @if($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                        @else
                            <span>{{ $user->initials() }}</span>
                        @endif
                    </template>
                </div>

                <div>
                    <h2 class="font-comic text-2xl">{{ $user->name }}</h2>
                    <p class="text-xs font-mono text-neutral-600">{{ $user->email }}</p>
                    <span class="mt-2 inline-block comic-badge {{ $user->isAdmin() ? 'bg-crimson text-white' : 'comic-accent-bg' }}">
                        {{ strtoupper($user->role) }}
                    </span>
                </div>

                <form method="POST" action="{{ route('account.avatar') }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t-2 border-ink">
                    @csrf
                    <label class="block text-left text-xs font-extrabold uppercase">Upload Avatar (Auto-Kompres WebP)</label>
                    <input
                        type="file"
                        name="avatar"
                        accept="image/*"
                        required
                        @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                        class="comic-input rounded text-xs py-1.5"
                    >
                    <button type="submit" class="w-full comic-btn comic-btn-primary py-2 rounded text-xs">
                        UNGGAH & KOMPRES AVATAR
                    </button>
                </form>

                @if($user->avatar_path)
                    <form method="POST" action="{{ route('account.avatar.remove') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full comic-btn comic-btn-white py-2 rounded text-xs">
                            Hapus Avatar
                        </button>
                    </form>
                @endif
            </div>

            <div class="comic-panel-sm p-4 rounded-lg grid grid-cols-3 text-center gap-2 bg-panel">
                <div class="p-2 border-r-2 border-ink">
                    <p class="font-comic text-2xl">{{ $ordersCount }}</p>
                    <p class="text-[11px] font-mono uppercase">Pesanan</p>
                </div>
                <div class="p-2 border-r-2 border-ink">
                    <p class="font-comic text-2xl">{{ $wishlistCount }}</p>
                    <p class="text-[11px] font-mono uppercase">Wishlist</p>
                </div>
                <div class="p-2">
                    <p class="font-comic text-2xl">{{ $reviewsCount }}</p>
                    <p class="text-[11px] font-mono uppercase">Ulasan</p>
                </div>
            </div>
        </div>

        {{-- Profile, Manga Theme & Password Forms --}}
        <div class="lg:col-span-8 space-y-6">
            <form method="POST" action="{{ route('account.profile') }}" class="comic-panel p-6 rounded-lg space-y-5">
                @csrf
                @method('PUT')

                <h2 class="font-comic text-2xl border-b-2 border-ink pb-2">BIODATA, ALAMAT & GAYA MANGA</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="comic-input rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Email *</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="comic-input rounded text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Telepon / WA</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="comic-input rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Kota</label>
                        <input type="text" name="city" value="{{ old('city', $user->city) }}" class="comic-input rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Kode Pos</label>
                        <input type="text" name="postal_code" value="{{ old('postal_code', $user->postal_code) }}" class="comic-input rounded text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Alamat Pengiriman Default</label>
                    <textarea name="address" rows="2" class="comic-input rounded text-sm">{{ old('address', $user->address) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Bio / Tagline Profil</label>
                    <input type="text" name="bio" value="{{ old('bio', $user->bio) }}" placeholder="Contoh: Mechanical keyboard tinkerer" class="comic-input rounded text-sm">
                </div>

                {{-- Manga Customization --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t-2 border-dashed border-neutral-300">
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-2">Aksen Warna Komik (Live Theme)</label>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach(['amber' => 'Volt Yellow', 'cyan' => 'Cyber Cyan', 'crimson' => 'Action Red', 'emerald' => 'Bio Emerald'] as $accKey => $accLabel)
                                <label class="comic-panel-sm p-2.5 rounded flex items-center gap-2 text-xs font-extrabold cursor-pointer">
                                    <input type="radio" name="ink_accent" value="{{ $accKey }}" @checked(old('ink_accent', $user->ink_accent) === $accKey) class="w-4 h-4 accent-ink">
                                    <span>{{ $accLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-2">Bingkai Avatar Komik</label>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach(['ink' => 'Solid Ink', 'volt' => 'Volt Outline', 'halftone' => 'Dashed Tone', 'crimson' => 'Crimson Ink'] as $frKey => $frLabel)
                                <label class="comic-panel-sm p-2.5 rounded flex items-center gap-2 text-xs font-extrabold cursor-pointer">
                                    <input type="radio" name="comic_frame" value="{{ $frKey }}" @checked(old('comic_frame', $user->comic_frame) === $frKey) class="w-4 h-4 accent-ink">
                                    <span>{{ $frLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <button type="submit" class="comic-btn comic-btn-primary px-6 py-3 rounded text-sm">
                    SIMPAN KUSTOMISASI AKUN
                </button>
            </form>

            {{-- Password Form --}}
            <form method="POST" action="{{ route('account.password') }}" class="comic-panel p-6 rounded-lg space-y-4">
                @csrf
                @method('PUT')

                <h2 class="font-comic text-2xl border-b-2 border-ink pb-2">UBAH PASSWORD KEAMANAN</h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Password Saat Ini *</label>
                        <input type="password" name="current_password" required class="comic-input rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Password Baru *</label>
                        <input type="password" name="password" required class="comic-input rounded text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Konfirmasi Baru *</label>
                        <input type="password" name="password_confirmation" required class="comic-input rounded text-sm">
                    </div>
                </div>

                <button type="submit" class="comic-btn comic-btn-dark px-6 py-2.5 rounded text-xs">
                    PERBARUI PASSWORD
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

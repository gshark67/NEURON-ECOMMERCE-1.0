@extends('layouts.app')

@section('title', 'Daftar Akun — NEURON SHOP')

@section('content')
<div class="max-w-md mx-auto px-4 pt-10">
    <div class="comic-panel-lg p-6 sm:p-8 rounded-lg space-y-5 bg-panel">
        <div class="text-center space-y-2">
            <span class="comic-badge comic-accent-bg">NEW PLAYER!</span>
            <h1 class="font-comic text-3xl">DAFTAR MEMBER BARU</h1>
            <p class="text-xs font-mono text-neutral-600">Buat akun untuk checkout cepat & kustomisasi tema komikmu.</p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Cichan" class="comic-input rounded text-sm">
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com" class="comic-input rounded text-sm">
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">No. Telepon / WhatsApp</label>
                <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx" class="comic-input rounded text-sm">
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Password * (min. 8 karakter)</label>
                <input type="password" name="password" required class="comic-input rounded text-sm">
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Konfirmasi Password *</label>
                <input type="password" name="password_confirmation" required class="comic-input rounded text-sm">
            </div>

            <button type="submit" class="w-full comic-btn comic-btn-primary py-3 rounded text-sm">
                BUAT AKUN NEURON →
            </button>
        </form>

        <div class="pt-4 border-t-2 border-dashed border-neutral-300 text-center text-xs font-bold">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="underline ml-1">Masuk di sini</a>
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Masuk — NEURON SHOP')

@section('content')
<div class="max-w-md mx-auto px-4 pt-10 space-y-6">
    <div class="comic-panel-lg p-6 sm:p-8 rounded-lg space-y-5 bg-panel">
        <div class="text-center space-y-2">
            <img src="{{ asset('images/neuron-logo.jpeg') }}" alt="NEURON SHOP" class="w-16 h-16 rounded-full border-3 border-ink mx-auto object-cover shadow-[3px_3px_0px_#09090b]">
            <h1 class="font-comic text-3xl">MASUK KE NEURON</h1>
            <p class="text-xs font-mono text-neutral-600">Akses keranjang tersimpan, pesanan, dan kustomisasi akun.</p>
        </div>

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@email.com" class="comic-input rounded text-sm">
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Password</label>
                <input type="password" name="password" required placeholder="••••••••" class="comic-input rounded text-sm">
            </div>

            <label class="flex items-center gap-2 text-xs font-bold cursor-pointer">
                <input type="checkbox" name="remember" class="w-4 h-4 accent-ink">
                <span>Ingat sesi saya</span>
            </label>

            <button type="submit" class="w-full comic-btn comic-btn-primary py-3 rounded text-sm">
                MASUK SEKARANG →
            </button>
        </form>

        <div class="pt-4 border-t-2 border-dashed border-neutral-300 text-center text-xs font-bold">
            Belum punya akun?
            <a href="{{ route('register') }}" class="underline text-crimson ml-1">Daftar Member Baru</a>
        </div>
    </div>

    {{-- Demo Credentials Box --}}
    <div class="comic-panel-sm p-4 rounded-md bg-tone text-xs font-mono space-y-1.5">
        <p class="font-extrabold uppercase">Akun Demo Siap Uji (Seeder):</p>
        <p><strong>Admin:</strong> admin@neuronshop.test / password</p>
        <p><strong>Customer:</strong> cichan@neuronshop.test / password</p>
    </div>
</div>
@endsection

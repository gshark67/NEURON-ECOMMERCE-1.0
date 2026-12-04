@extends('layouts.admin')

@section('title', 'Pengaturan Toko — Admin NEURON SHOP')
@section('heading', 'PENGATURAN TOKO')
@section('subheading', 'Ubah banner hero, ticker promo, rekening pembayaran, dan tarif ongkir secara langsung')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-3xl comic-panel p-6 rounded-md space-y-4">
        @csrf
        @method('PUT')

        @foreach($settings as $setting)
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">
                    {{ $setting->label }}
                    <span class="font-mono text-[10px] text-neutral-500">({{ $setting->key }})</span>
                </label>
                @if(mb_strlen((string) $setting->value) > 70)
                    <textarea name="settings[{{ $setting->key }}]" rows="2" class="comic-input rounded text-sm">{{ old('settings.'.$setting->key, $setting->value) }}</textarea>
                @else
                    <input type="text" name="settings[{{ $setting->key }}]" value="{{ old('settings.'.$setting->key, $setting->value) }}" class="comic-input rounded text-sm">
                @endif
            </div>
        @endforeach

        <button type="submit" class="comic-btn comic-btn-primary px-6 py-3 rounded text-sm">
            SIMPAN PENGATURAN TOKO
        </button>
    </form>
@endsection

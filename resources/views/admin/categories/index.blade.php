@extends('layouts.admin')

@section('title', 'Kategori Produk — Admin NEURON SHOP')
@section('heading', 'KATEGORI PRODUK')
@section('subheading', 'Kelola kategori katalog dan urutan tampilan')

@section('header_actions')
    <a href="{{ route('admin.categories.create') }}" class="comic-btn comic-btn-primary px-4 py-2 rounded text-xs">+ Tambah Kategori</a>
@endsection

@section('content')
    <div class="comic-panel rounded-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead class="bg-ink text-white uppercase font-mono">
                    <tr>
                        <th class="p-3 text-left">Kategori</th>
                        <th class="p-3 text-center">Badge</th>
                        <th class="p-3 text-center">Urutan</th>
                        <th class="p-3 text-center">Jumlah Produk</th>
                        <th class="p-3 text-center">Status</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-neutral-200 bg-panel">
                    @foreach($categories as $category)
                        <tr class="hover:bg-tone/40">
                            <td class="p-3">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $category->imageUrl() ?? asset('images/neuron-logo.jpeg') }}" alt="{{ $category->name }}" class="w-11 h-11 object-cover border-2 border-ink rounded shrink-0">
                                    <div>
                                        <p class="font-extrabold text-sm">{{ $category->name }}</p>
                                        <p class="font-mono text-[11px] text-neutral-500">{{ $category->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="p-3 text-center">
                                @if($category->badge_text)
                                    <span class="comic-badge comic-accent-bg">{{ $category->badge_text }}</span>
                                @else
                                    <span class="text-neutral-400">-</span>
                                @endif
                            </td>
                            <td class="p-3 text-center font-mono font-bold">{{ $category->sort_order }}</td>
                            <td class="p-3 text-center font-mono font-black">{{ $category->products_count }}</td>
                            <td class="p-3 text-center">
                                <span class="comic-badge {{ $category->is_active ? 'bg-emerald-ink' : 'bg-neutral-300' }}">
                                    {{ $category->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                </span>
                            </td>
                            <td class="p-3 text-right">
                                <div class="inline-flex gap-1.5">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="comic-btn comic-btn-primary px-2.5 py-1 rounded text-[11px]">Edit</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori {{ $category->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="comic-btn comic-btn-danger px-2.5 py-1 rounded text-[11px]">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $categories->links() }}</div>
@endsection

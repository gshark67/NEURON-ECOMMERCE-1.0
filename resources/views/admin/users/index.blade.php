@extends('layouts.admin')

@section('title', 'Pengguna & Role — Admin NEURON SHOP')
@section('heading', 'MANAJEMEN PENGGUNA')
@section('subheading', 'Atur role Admin/Customer dan status keaktifan akun')

@section('content')
    <form method="GET" action="{{ route('admin.users.index') }}" class="comic-panel-sm p-4 rounded-md grid grid-cols-1 sm:grid-cols-3 gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau telepon..." class="comic-input rounded text-xs">
        <select name="role" class="comic-input rounded text-xs">
            <option value="">Semua Role</option>
            <option value="customer" @selected(request('role') === 'customer')>Customer</option>
            <option value="admin" @selected(request('role') === 'admin')>Admin</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 comic-btn comic-btn-dark py-2 rounded text-xs">Filter</button>
            <a href="{{ route('admin.users.index') }}" class="comic-btn comic-btn-white px-3 py-2 rounded text-xs">Reset</a>
        </div>
    </form>

    <div class="comic-panel rounded-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead class="bg-ink text-white uppercase font-mono">
                    <tr>
                        <th class="p-3 text-left">Pengguna</th>
                        <th class="p-3 text-center">Order</th>
                        <th class="p-3 text-left">Role & Status</th>
                        <th class="p-3 text-right">Simpan</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-neutral-200 bg-panel">
                    @foreach($users as $user)
                        <tr>
                            <td class="p-3">
                                <p class="font-extrabold text-sm">{{ $user->name }}</p>
                                <p class="font-mono text-[11px] text-neutral-600">{{ $user->email }} {{ $user->phone ? '• '.$user->phone : '' }}</p>
                            </td>
                            <td class="p-3 text-center font-mono font-black">{{ $user->orders_count }}</td>
                            <td class="p-3" colspan="2">
                                <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex flex-wrap items-center justify-end gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="comic-input w-32 py-1 text-xs rounded">
                                        <option value="customer" @selected($user->role === 'customer')>Customer</option>
                                        <option value="admin" @selected($user->role === 'admin')>Admin</option>
                                    </select>
                                    <select name="is_active" class="comic-input w-28 py-1 text-xs rounded">
                                        <option value="1" @selected($user->is_active)>Aktif</option>
                                        <option value="0" @selected(!$user->is_active)>Nonaktif</option>
                                    </select>
                                    <button type="submit" class="comic-btn comic-btn-primary px-3 py-1.5 rounded text-[11px]">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $users->links() }}</div>
@endsection

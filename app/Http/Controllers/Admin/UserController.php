<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->withCount('orders')->latest();

        if ($search = trim((string) $request->string('q'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($role = trim((string) $request->string('role'))) {
            $query->where('role', $role);
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:customer,admin'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ((int) $user->id === (int) $request->user()->id) {
            if ($validated['role'] !== 'admin' || ! $validated['is_active']) {
                return back()->with('error', 'Kamu tidak dapat menurunkan role atau menonaktifkan akunmu sendiri.');
            }
        }

        $user->update([
            'role' => $validated['role'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        return back()->with('success', "Akun {$user->name} berhasil diperbarui.");
    }
}

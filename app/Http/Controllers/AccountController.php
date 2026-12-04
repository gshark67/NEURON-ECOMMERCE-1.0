<?php

namespace App\Http\Controllers;

use App\Services\ImageCompressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private readonly ImageCompressionService $imageCompression) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $ordersCount = $user->orders()->count();
        $wishlistCount = $user->wishlists()->count();
        $reviewsCount = $user->reviews()->count();

        return view('account.edit', compact('user', 'ordersCount', 'wishlistCount', 'reviewsCount'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'bio' => ['nullable', 'string', 'max:280'],
            'ink_accent' => ['required', 'in:amber,cyan,crimson,emerald'],
            'comic_frame' => ['required', 'in:ink,volt,halftone,crimson'],
        ]);

        $user->update($validated);

        return back()->with('success', 'Profil & kustomisasi Manga Inked akun berhasil disimpan!');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ], [
            'avatar.required' => 'Pilih gambar avatar untuk diunggah.',
            'avatar.image' => 'File avatar harus berupa gambar valid.',
            'avatar.max' => 'Ukuran avatar maksimal 4MB.',
        ]);

        $user = $request->user();
        $metrics = $this->imageCompression->compressWithMetrics(
            $request->file('avatar'),
            'avatars',
            512,
            512,
            82,
            true
        );

        $this->imageCompression->deleteStored($user->avatar_path);
        $user->update(['avatar_path' => $metrics['path']]);

        return back()->with(
            'success',
            "Avatar diperbarui & dikompresi otomatis ({$metrics['driver']}, hemat {$metrics['savings_percent']}%)."
        );
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->imageCompression->deleteStored($user->avatar_path);
        $user->update(['avatar_path' => null]);

        return back()->with('success', 'Avatar dikembalikan ke inisial komik default.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password akun berhasil diperbarui!');
    }
}

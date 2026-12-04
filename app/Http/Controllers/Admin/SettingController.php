<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $settings = StoreSetting::query()->orderBy('group')->orderBy('id')->get();

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:1000'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            StoreSetting::query()->where('key', $key)->update(['value' => $value]);
        }

        StoreSetting::clearCache();

        return back()->with('success', 'Pengaturan toko NEURON SHOP berhasil diperbarui!');
    }
}

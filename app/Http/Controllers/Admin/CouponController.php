<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        $coupons = Coupon::query()->latest()->paginate(15);

        return view('admin.coupons.index', compact('coupons'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:40', 'unique:coupons,code'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'integer', 'min:1'],
            'min_order' => ['nullable', 'integer', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ]);

        if ($validated['type'] === 'percent' && $validated['value'] > 100) {
            return back()->withInput()->withErrors(['value' => 'Diskon persentase maksimal 100%.']);
        }

        $normalizedCode = strtoupper(trim($validated['code']));
        if (Coupon::query()->whereRaw('UPPER(code) = ?', [$normalizedCode])->exists()) {
            return back()->withInput()->withErrors(['code' => 'Kode kupon sudah digunakan.']);
        }

        Coupon::query()->create([
            'code' => $normalizedCode,
            'type' => $validated['type'],
            'value' => $validated['value'],
            'min_order' => $validated['min_order'] ?? 0,
            'max_uses' => $validated['max_uses'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Kupon promo baru berhasil dibuat!');
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:40', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'integer', 'min:1'],
            'min_order' => ['nullable', 'integer', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
            'expires_at' => ['nullable', 'date'],
        ]);

        if ($validated['type'] === 'percent' && $validated['value'] > 100) {
            return back()->withInput()->withErrors(['value' => 'Diskon persentase maksimal 100%.']);
        }

        $normalizedCode = strtoupper(trim($validated['code']));
        if (Coupon::query()
            ->where('id', '!=', $coupon->id)
            ->whereRaw('UPPER(code) = ?', [$normalizedCode])
            ->exists()) {
            return back()->withInput()->withErrors(['code' => 'Kode kupon sudah digunakan.']);
        }

        $coupon->update([
            'code' => $normalizedCode,
            'type' => $validated['type'],
            'value' => $validated['value'],
            'min_order' => $validated['min_order'] ?? 0,
            'max_uses' => $validated['max_uses'] ?? null,
            'is_active' => (bool) $validated['is_active'],
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return back()->with('success', "Kupon {$coupon->code} berhasil diperbarui.");
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $coupon->delete();

        return back()->with('success', "Kupon {$code} dihapus.");
    }
}

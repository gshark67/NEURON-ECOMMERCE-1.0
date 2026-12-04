<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function index(): View
    {
        $items = $this->cartService->getItems();
        $subtotal = $this->cartService->getSubtotal();

        $activeCoupons = Coupon::query()
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->get();

        return view('store.cart', compact('items', 'subtotal', 'activeCoupons'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);

        if (! $product->is_active || $product->stock < 1) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Stok produk sedang habis.'], 422);
            }

            return back()->with('error', 'Maaf, stok produk sedang habis.');
        }

        $qty = (int) ($validated['quantity'] ?? 1);
        $this->cartService->addProduct($product, $qty);
        $totalCount = $this->cartService->getTotalQuantity();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "{$product->name} masuk ke keranjang!",
                'cart_count' => $totalCount,
            ]);
        }

        return back()->with('success', "{$product->name} berhasil ditambahkan ke keranjang!");
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        if (! $this->cartService->ownsItem($cartItem)) {
            abort(403);
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $this->cartService->updateQuantity($cartItem, (int) $validated['quantity']);

        return back()->with('success', 'Jumlah item keranjang diperbarui.');
    }

    public function destroy(CartItem $cartItem): RedirectResponse
    {
        if (! $this->cartService->ownsItem($cartItem)) {
            abort(403);
        }

        $this->cartService->removeItem($cartItem);

        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function validateCoupon(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->string('code')));
        $subtotal = $this->cartService->getSubtotal();

        if ($code === '') {
            return response()->json(['valid' => false, 'message' => 'Masukkan kode kupon terlebih dahulu.'], 422);
        }

        $coupon = Coupon::query()->where('code', $code)->first();
        if (! $coupon || ! $coupon->isValidForSubtotal($subtotal)) {
            return response()->json([
                'valid' => false,
                'message' => $coupon
                    ? 'Kupon belum memenuhi syarat minimal belanja '.Product::formatRupiah($coupon->min_order).' atau sudah kadaluarsa.'
                    : 'Kode kupon tidak ditemukan.',
            ], 422);
        }

        $discount = $coupon->calculateDiscount($subtotal);

        return response()->json([
            'valid' => true,
            'code' => $coupon->code,
            'discount' => $discount,
            'formatted_discount' => Product::formatRupiah($discount),
            'message' => "Kupon {$coupon->code} aktif! Hemat ".Product::formatRupiah($discount),
        ]);
    }
}

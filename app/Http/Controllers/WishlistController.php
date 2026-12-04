<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $wishlists = Wishlist::query()
            ->with('product.category')
            ->where('user_id', $request->user()->id)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->latest()
            ->paginate(12);

        return view('store.wishlist', compact('wishlists'));
    }

    public function toggle(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);
        $userId = $request->user()->id;

        $existing = Wishlist::query()
            ->where('user_id', $userId)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $saved = false;
            $message = "{$product->name} dihapus dari wishlist.";
        } else {
            Wishlist::query()->create([
                'user_id' => $userId,
                'product_id' => $product->id,
            ]);
            $saved = true;
            $message = "{$product->name} disimpan ke wishlist!";
        }

        if ($request->expectsJson()) {
            return response()->json(['saved' => $saved, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}

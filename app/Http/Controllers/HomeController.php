<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['activeProducts as products_count'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $featuredProducts = Product::query()
            ->active()
            ->with('category')
            ->where('is_featured', true)
            ->orderByDesc('sold_count')
            ->limit(8)
            ->get();

        $latestProducts = Product::query()
            ->active()
            ->with('category')
            ->latest()
            ->limit(8)
            ->get();

        $activeCoupons = Coupon::query()
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('value')
            ->limit(3)
            ->get();

        return view('store.home', compact('categories', 'featuredProducts', 'latestProducts', 'activeCoupons'));
    }
}

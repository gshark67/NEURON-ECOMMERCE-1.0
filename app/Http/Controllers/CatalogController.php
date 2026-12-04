<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['activeProducts as products_count'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $query = Product::query()->active()->with('category');

        if ($search = trim((string) $request->string('q'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($categorySlug = trim((string) $request->string('category'))) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($badge = trim((string) $request->string('badge'))) {
            $query->where('badge', $badge);
        }

        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }

        if ($request->boolean('promo')) {
            $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price');
        }

        $minPrice = $request->integer('min_price');
        if ($minPrice > 0) {
            $query->where(DB::raw('COALESCE(sale_price, price)'), '>=', $minPrice);
        }

        $maxPrice = $request->integer('max_price');
        if ($maxPrice > 0) {
            $query->where(DB::raw('COALESCE(sale_price, price)'), '<=', $maxPrice);
        }

        $sort = (string) $request->string('sort', 'newest');
        match ($sort) {
            'price_asc' => $query->orderBy(DB::raw('COALESCE(sale_price, price)'), 'asc'),
            'price_desc' => $query->orderBy(DB::raw('COALESCE(sale_price, price)'), 'desc'),
            'popular' => $query->orderByDesc('sold_count')->orderByDesc('views_count'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();
        $availableBadges = Product::query()->active()->whereNotNull('badge')->distinct()->pluck('badge');

        return view('store.catalog', compact('products', 'categories', 'availableBadges', 'sort'));
    }

    public function liveSearch(Request $request): JsonResponse
    {
        $search = trim((string) $request->string('q'));
        if (mb_strlen($search) < 2) {
            return response()->json(['products' => []]);
        }

        $products = Product::query()
            ->active()
            ->with('category')
            ->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%");
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('sold_count')
            ->limit(6)
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'category' => $product->category?->name ?? 'Gear',
                'price' => Product::formatRupiah($product->effectivePrice()),
                'image' => $product->imageUrl(),
                'stock' => $product->stock,
                'url' => route('catalog.show', $product),
            ]);

        return response()->json(['products' => $products]);
    }

    public function show(Product $product): View
    {
        if (! $product->is_active && ! auth()->user()?->isAdmin()) {
            abort(404);
        }

        $product->increment('views_count');
        $product->load(['category', 'reviews.user']);

        $avgRating = round((float) ($product->reviews->avg('rating') ?? 0), 1);

        $relatedProducts = Product::query()
            ->active()
            ->with('category')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->orderByDesc('sold_count')
            ->limit(4)
            ->get();

        return view('store.product', compact('product', 'avgRating', 'relatedProducts'));
    }

    public function storeReview(Request $request, Product $product): RedirectResponse
    {
        if (! $product->is_active && ! $request->user()->isAdmin()) {
            abort(404);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:120'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rating.required' => 'Pilih rating bintang 1-5.',
            'comment.required' => 'Tulis ulasan singkat tentang produk ini.',
            'comment.min' => 'Ulasan minimal 5 karakter.',
        ]);

        ProductReview::query()->updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $request->user()->id],
            [
                'rating' => $validated['rating'],
                'title' => $validated['title'] ?? null,
                'comment' => $validated['comment'],
            ]
        );

        return back()->with('success', 'Ulasan komik kamu berhasil disimpan! Terima kasih atas masukannya.');
    }
}

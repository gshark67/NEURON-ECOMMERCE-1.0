<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\ImageCompressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly ImageCompressionService $imageCompression) {}

    public function index(Request $request): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $query = Product::query()->with('category')->latest();

        if ($search = trim((string) $request->string('q'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->integer('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        $products = $query->paginate(12)->withQueryString();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        $slug = $this->uniqueSlug($validated['name']);
        $specs = $this->parseSpecs($request->input('spec_keys', []), $request->input('spec_values', []));

        $compressionInfo = null;
        $imagePath = null;
        if ($request->hasFile('image')) {
            $metrics = $this->imageCompression->compressWithMetrics(
                $request->file('image'),
                'products',
                1200,
                1200,
                82
            );
            $imagePath = $metrics['path'];
            $compressionInfo = "Gambar utama dikompresi ({$metrics['driver']}, hemat {$metrics['savings_percent']}%).";
        }

        $gallery = [];
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $file) {
                $gallery[] = $this->imageCompression->compressAndStore($file, 'products/gallery', 1200, 1200, 80);
            }
        }

        Product::query()->create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => $slug,
            'sku' => strtoupper($validated['sku']),
            'summary' => $validated['summary'] ?? null,
            'description' => $validated['description'],
            'price' => $validated['price'],
            'sale_price' => $validated['sale_price'] ?: null,
            'stock' => $validated['stock'],
            'badge' => $validated['badge'] ? strtoupper($validated['badge']) : null,
            'specs' => $specs,
            'ai_keywords' => $validated['ai_keywords'] ?? null,
            'ai_summary' => $validated['ai_summary'] ?? null,
            'use_cases' => $validated['use_cases'] ?? null,
            'image_path' => $imagePath,
            'gallery' => $gallery,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.products.index')
            ->with('success', trim("Produk {$validated['name']} berhasil ditambahkan! {$compressionInfo}"));
    }

    public function edit(Product $product): View
    {
        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request, $product->id);

        $specs = $this->parseSpecs($request->input('spec_keys', []), $request->input('spec_values', []));
        $imagePath = $product->image_path;
        $compressionInfo = null;

        if ($request->hasFile('image')) {
            $metrics = $this->imageCompression->compressWithMetrics(
                $request->file('image'),
                'products',
                1200,
                1200,
                82
            );
            $this->imageCompression->deleteStored($product->image_path);
            $imagePath = $metrics['path'];
            $compressionInfo = "Gambar baru dikompresi ({$metrics['driver']}, hemat {$metrics['savings_percent']}%).";
        }

        $existingGallery = is_array($product->gallery) ? $product->gallery : [];
        $removePaths = $request->input('remove_gallery', []);
        if (is_array($removePaths) && $removePaths !== []) {
            foreach ($removePaths as $removePath) {
                if (is_string($removePath)) {
                    $this->imageCompression->deleteStored($removePath);
                }
            }
            $existingGallery = array_values(array_diff($existingGallery, $removePaths));
        }

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $file) {
                $existingGallery[] = $this->imageCompression->compressAndStore($file, 'products/gallery', 1200, 1200, 80);
            }
        }

        $product->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'sku' => strtoupper($validated['sku']),
            'summary' => $validated['summary'] ?? null,
            'description' => $validated['description'],
            'price' => $validated['price'],
            'sale_price' => $validated['sale_price'] ?: null,
            'stock' => $validated['stock'],
            'badge' => $validated['badge'] ? strtoupper($validated['badge']) : null,
            'specs' => $specs,
            'ai_keywords' => $validated['ai_keywords'] ?? null,
            'ai_summary' => $validated['ai_summary'] ?? null,
            'use_cases' => $validated['use_cases'] ?? null,
            'image_path' => $imagePath,
            'gallery' => $existingGallery,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.products.index')
            ->with('success', trim("Produk {$product->name} berhasil diperbarui! {$compressionInfo}"));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Produk {$name} berhasil dihapus dari katalog.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'summary' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10'],
            'price' => ['required', 'integer', 'min:1000'],
            'sale_price' => ['nullable', 'integer', 'min:500', 'lt:price'],
            'stock' => ['required', 'integer', 'min:0'],
            'badge' => ['nullable', 'string', 'max:30'],
            'ai_keywords' => ['nullable', 'string', 'max:500'],
            'ai_summary' => ['nullable', 'string', 'max:500'],
            'use_cases' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'gallery.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ], [
            'sale_price.lt' => 'Harga promo harus lebih rendah dari harga normal.',
            'sku.unique' => 'SKU sudah digunakan produk lain.',
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $counter = 2;

        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * @param  array<int, mixed>  $keys
     * @param  array<int, mixed>  $values
     * @return array<string, string>
     */
    private function parseSpecs(array $keys, array $values): array
    {
        $specs = [];
        foreach ($keys as $index => $key) {
            $cleanKey = trim((string) $key);
            $cleanVal = trim((string) ($values[$index] ?? ''));
            if ($cleanKey !== '' && $cleanVal !== '') {
                $specs[$cleanKey] = $cleanVal;
            }
        }

        return $specs;
    }
}

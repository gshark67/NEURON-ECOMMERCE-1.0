<?php

namespace App\Services;

use App\Models\AiProductCatalog;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AiCatalogSyncService
{
    public function syncProduct(Product $product): ?AiProductCatalog
    {
        if (! Schema::hasTable('ai_product_catalog')) {
            return null;
        }

        if ($product->trashed()) {
            $this->removeProduct($product->id);

            return null;
        }

        $product->loadMissing('category');
        $category = $product->category;

        $categoryName = $category?->name ?? 'Komponen Elektronika';
        $categorySlug = $category?->slug ?? 'komponen';
        $categoryActive = $category ? (bool) $category->is_active : true;
        $isActive = (bool) $product->is_active && $categoryActive;

        $effectivePrice = $product->effectivePrice();
        $hasDiscount = $product->hasDiscount();

        $specs = is_array($product->specs) ? $product->specs : [];
        $specsPairs = [];
        foreach ($specs as $key => $value) {
            $cleanKey = trim((string) $key);
            $cleanValue = trim((string) $value);
            if ($cleanKey !== '' && $cleanValue !== '') {
                $specsPairs[] = "{$cleanKey}: {$cleanValue}";
            }
        }
        $specsText = implode(' | ', $specsPairs);

        $shortDescription = $this->buildShortDescription($product);
        $keywords = $this->buildKeywords($product, $categoryName, $specs);
        $useCases = trim((string) ($product->use_cases ?? ''));

        $searchBlob = $this->buildSearchBlob([
            $product->name,
            $product->sku,
            $product->slug,
            $categoryName,
            $product->badge ?? '',
            $shortDescription,
            $product->summary ?? '',
            $product->description ?? '',
            $specsText,
            $keywords,
            $useCases,
        ]);

        $imageUrl = Product::resolvePathUrl($product->image_path) ?? '/images/neuron-logo.jpeg';
        $productUrl = route('catalog.show', ['product' => $product->slug], false);

        return AiProductCatalog::query()->updateOrCreate(
            ['product_id' => $product->id],
            [
                'category_id' => $product->category_id,
                'category_name' => $categoryName,
                'category_slug' => $categorySlug,
                'sku' => $product->sku,
                'name' => $product->name,
                'slug' => $product->slug,
                'product_url' => $productUrl,
                'image_url' => $imageUrl,
                'badge' => $product->badge,
                'price' => (int) ($product->price ?? 0),
                'sale_price' => $product->sale_price !== null ? (int) $product->sale_price : null,
                'effective_price' => $effectivePrice,
                'formatted_price' => Product::formatRupiah($effectivePrice),
                'original_formatted_price' => $hasDiscount ? Product::formatRupiah((int) $product->price) : null,
                'discount_percent' => $product->discountPercent(),
                'stock' => (int) ($product->stock ?? 0),
                'is_available' => $isActive && ((int) ($product->stock ?? 0)) > 0,
                'is_active' => $isActive,
                'is_featured' => (bool) ($product->is_featured ?? false),
                'sold_count' => (int) ($product->sold_count ?? 0),
                'short_description' => $shortDescription,
                'specs_text' => $specsText !== '' ? $specsText : null,
                'specs_json' => $specs !== [] ? $specs : null,
                'keywords' => $keywords !== '' ? $keywords : null,
                'use_cases' => $useCases !== '' ? $useCases : null,
                'search_blob' => $searchBlob,
            ]
        );
    }

    public function removeProduct(int $productId): void
    {
        if (! Schema::hasTable('ai_product_catalog')) {
            return;
        }

        AiProductCatalog::query()->where('product_id', $productId)->delete();
    }

    public function syncCategoryProducts(Category $category): int
    {
        if (! Schema::hasTable('ai_product_catalog')) {
            return 0;
        }

        $count = 0;
        $category->products()->with('category')->chunkById(100, function ($products) use (&$count): void {
            foreach ($products as $product) {
                $this->syncProduct($product);
                $count++;
            }
        });

        return $count;
    }

    public function syncAll(): int
    {
        if (! Schema::hasTable('ai_product_catalog')) {
            return 0;
        }

        $activeProductIds = Product::query()->pluck('id')->all();

        AiProductCatalog::query()
            ->when(
                $activeProductIds !== [],
                fn ($q) => $q->whereNotIn('product_id', $activeProductIds),
                fn ($q) => $q
            )
            ->delete();

        $count = 0;
        Product::query()->with('category')->chunkById(100, function ($products) use (&$count): void {
            foreach ($products as $product) {
                $this->syncProduct($product);
                $count++;
            }
        });

        return $count;
    }

    private function buildShortDescription(Product $product): string
    {
        $raw = trim((string) ($product->ai_summary ?: $product->summary ?: $product->description ?: $product->name));
        $normalized = (string) preg_replace('/\s+/', ' ', strip_tags($raw));

        return Str::limit($normalized, 280);
    }

    /**
     * @param  array<string, mixed>  $specs
     */
    private function buildKeywords(Product $product, string $categoryName, array $specs): string
    {
        $parts = [
            trim((string) ($product->ai_keywords ?? '')),
            $product->name,
            $product->sku,
            str_replace(['-', '_', '/'], ' ', $product->sku),
            $categoryName,
            str_replace(['-', '_', '/'], ' ', $categoryName),
        ];

        foreach ($specs as $key => $value) {
            $parts[] = (string) $key;
            $parts[] = (string) $value;
        }

        $tokens = preg_split('/[\s,|;]+/', Str::lower(implode(' ', $parts))) ?: [];
        $unique = [];
        foreach ($tokens as $token) {
            $clean = trim($token, " \t\n\r\0\x0B.,:()[]");
            if ($clean !== '' && mb_strlen($clean) >= 2 && ! in_array($clean, $unique, true)) {
                $unique[] = $clean;
            }
        }

        return implode(' ', $unique);
    }

    /**
     * @param  array<int, string>  $segments
     */
    private function buildSearchBlob(array $segments): string
    {
        $joined = implode(' ', array_filter($segments, fn (string $s): bool => trim($s) !== ''));
        $normalized = (string) preg_replace('/\s+/', ' ', Str::lower($joined));

        return trim($normalized);
    }
}

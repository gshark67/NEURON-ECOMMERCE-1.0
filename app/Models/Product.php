<?php

namespace App\Models;

use App\Services\AiCatalogSyncService;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'category_id',
    'name',
    'slug',
    'sku',
    'summary',
    'description',
    'price',
    'sale_price',
    'stock',
    'badge',
    'specs',
    'ai_keywords',
    'ai_summary',
    'use_cases',
    'image_path',
    'gallery',
    'is_featured',
    'is_active',
    'sold_count',
    'views_count',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saved(function (Product $product): void {
            app(AiCatalogSyncService::class)->syncProduct($product);
        });

        static::deleted(function (Product $product): void {
            app(AiCatalogSyncService::class)->removeProduct($product->id);
        });

        static::restored(function (Product $product): void {
            app(AiCatalogSyncService::class)->syncProduct($product);
        });

        static::forceDeleted(function (Product $product): void {
            app(AiCatalogSyncService::class)->removeProduct($product->id);
        });
    }

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'sale_price' => 'integer',
            'stock' => 'integer',
            'specs' => 'array',
            'gallery' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sold_count' => 'integer',
            'views_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function aiCatalog(): HasOne
    {
        return $this->hasOne(AiProductCatalog::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->latest();
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function effectivePrice(): int
    {
        if ($this->sale_price !== null && $this->sale_price > 0 && $this->sale_price < $this->price) {
            return $this->sale_price;
        }

        return $this->price;
    }

    public function hasDiscount(): bool
    {
        return $this->sale_price !== null && $this->sale_price > 0 && $this->sale_price < $this->price;
    }

    public function discountPercent(): int
    {
        if (! $this->hasDiscount() || $this->price <= 0) {
            return 0;
        }

        return (int) round((($this->price - $this->sale_price) / $this->price) * 100);
    }

    public function imageUrl(): string
    {
        return self::resolvePathUrl($this->image_path) ?? asset('images/neuron-logo.jpeg');
    }

    /**
     * @return array<int, string>
     */
    public function galleryUrls(): array
    {
        $paths = [];
        if ($this->image_path) {
            $paths[] = $this->image_path;
        }

        if (is_array($this->gallery)) {
            foreach ($this->gallery as $path) {
                if (is_string($path) && $path !== '' && ! in_array($path, $paths, true)) {
                    $paths[] = $path;
                }
            }
        }

        if ($paths === []) {
            return [asset('images/neuron-logo.jpeg')];
        }

        return array_values(array_filter(array_map(
            fn (string $path): ?string => self::resolvePathUrl($path),
            $paths
        )));
    }

    public static function resolvePathUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    public static function formatRupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}

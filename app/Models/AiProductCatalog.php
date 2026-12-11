<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'category_id',
    'category_name',
    'category_slug',
    'sku',
    'name',
    'slug',
    'product_url',
    'image_url',
    'badge',
    'price',
    'sale_price',
    'effective_price',
    'formatted_price',
    'original_formatted_price',
    'discount_percent',
    'stock',
    'is_available',
    'is_active',
    'is_featured',
    'sold_count',
    'short_description',
    'specs_text',
    'specs_json',
    'keywords',
    'use_cases',
    'search_blob',
])]
class AiProductCatalog extends Model
{
    protected $table = 'ai_product_catalog';

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'category_id' => 'integer',
            'price' => 'integer',
            'sale_price' => 'integer',
            'effective_price' => 'integer',
            'discount_percent' => 'integer',
            'stock' => 'integer',
            'is_available' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sold_count' => 'integer',
            'specs_json' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_available', true);
    }

    /**
     * Format item into an aligned chat product card payload.
     *
     * @return array<string, mixed>
     */
    public function toChatCard(): array
    {
        return [
            'id' => $this->product_id,
            'catalog_id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'category_name' => $this->category_name,
            'category_slug' => $this->category_slug,
            'badge' => $this->badge,
            'price' => $this->price,
            'sale_price' => $this->sale_price,
            'effective_price' => $this->effective_price,
            'formatted_price' => $this->formatted_price,
            'original_formatted_price' => $this->original_formatted_price,
            'discount_percent' => $this->discount_percent,
            'stock' => $this->stock,
            'is_available' => $this->is_available,
            'short_description' => $this->short_description,
            'specs_text' => $this->specs_text,
            'image_url' => $this->image_url,
            'product_url' => $this->product_url,
        ];
    }
}

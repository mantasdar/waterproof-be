<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'brand',
        'model',
        'category_id',
        'gender_id',
        'product_type',
        'features',
        'material',
        'weight',
        'is_waterproof',
        'waterproof_rating',
        'country',
    ];

    protected $casts = [
        'is_waterproof' => 'boolean',
        'waterproof_rating' => 'integer',
        'features' => 'array',
        'material' => 'array',
    ];

    /**
     * Get the category this product belongs to
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the gender this product belongs to
     */
    public function gender(): BelongsTo
    {
        return $this->belongsTo(Gender::class);
    }

    /**
     * Get the stores that sell this product
     */
    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class, 'product_store')
            ->withPivot([
                'external_id',
                'price',
                'currency',
                'original_price',
                'discount_percentage',
                'url',
                'image_url',
                'sizes_available',
                'colors_available',
                'availability',
                'delivery_info',
                'scraped_at',
            ])
            ->withTimestamps();
    }

    /**
     * Get stores where product is in stock
     */
    public function availableStores(): BelongsToMany
    {
        return $this->stores()->wherePivot('availability', 'in_stock');
    }

    /**
     * Get cheapest price across all stores
     */
    public function cheapestPrice(): ?float
    {
        return $this->stores()
            ->wherePivot('availability', 'in_stock')
            ->min('product_store.price');
    }

    /**
     * Get store with cheapest price
     */
    public function cheapestStore()
    {
        return $this->stores()
            ->wherePivot('availability', 'in_stock')
            ->orderBy('product_store.price', 'asc')
            ->first();
    }

    /**
     * Scope for waterproof products
     */
    public function scopeWaterproof($query)
    {
        return $query->where('is_waterproof', true);
    }

    /**
     * Scope for specific product type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('product_type', $type);
    }

    /**
     * Scope by brand
     */
    public function scopeByBrand($query, string $brand)
    {
        return $query->where('brand', $brand);
    }
}

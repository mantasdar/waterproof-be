<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    protected $fillable = [
        'name',
        'code',
        'url',
        'country',
        'is_active',
        'scraper_config',
        'last_scraped_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'scraper_config' => 'array',
        'last_scraped_at' => 'datetime',
    ];

    /**
     * Get all products this store sells
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_store')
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
     * Get all scrape logs for this store
     */
    public function scrapeLogs(): HasMany
    {
        return $this->hasMany(ScrapeLog::class);
    }

    /**
     * Get only products in stock
     */
    public function availableProducts(): BelongsToMany
    {
        return $this->products()->wherePivot('availability', 'in_stock');
    }

    /**
     * Get only waterproof products
     */
    public function waterproofProducts(): BelongsToMany
    {
        return $this->products()->where('is_waterproof', true);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrapeLog extends Model
{
    protected $fillable = [
        'store_id',
        'status',
        'products_found',
        'products_created',
        'products_updated',
        'error_message',
        'duration_seconds',
    ];

    protected $casts = [
        'products_found' => 'integer',
        'products_created' => 'integer',
        'products_updated' => 'integer',
        'duration_seconds' => 'integer',
    ];

    /**
     * Get the store for this log
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Mark the scrape as completed successfully
     */
    public function markAsSuccess(int $found, int $created, int $updated, int $duration): void
    {
        $this->update([
            'status' => 'success',
            'products_found' => $found,
            'products_created' => $created,
            'products_updated' => $updated,
            'duration_seconds' => $duration,
        ]);
    }

    /**
     * Mark the scrape as failed
     */
    public function markAsFailed(string $error, int $duration): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $error,
            'duration_seconds' => $duration,
        ]);
    }
}

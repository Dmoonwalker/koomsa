<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CatalogProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'participant_id',
        'product_id',
        'name',
        'description',
        'price',
        'currency',
        'image_url',
        'image_path',
        'images',
        'category',
        'retailer_id',
        'url',
        'is_hidden',
        'is_available',
        'metadata',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'images' => 'array',
        'metadata' => 'array',
        'is_hidden' => 'boolean',
        'is_available' => 'boolean',
    ];

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /**
     * Get the main image URL (local storage or original URL)
     */
    public function getMainImageUrlAttribute()
    {
        if ($this->image_path && Storage::disk('public')->exists($this->image_path)) {
            return asset('storage/' . $this->image_path);
        }

        return $this->image_url;
    }

    /**
     * Get all image URLs
     */
    public function getAllImageUrlsAttribute()
    {
        $urls = [];

        // Add main image
        if ($this->main_image_url) {
            $urls[] = $this->main_image_url;
        }

        // Add additional images
        if ($this->images && is_array($this->images)) {
            foreach ($this->images as $image) {
                if (isset($image['url'])) {
                    $urls[] = $image['url'];
                }
            }
        }

        return array_unique($urls);
    }

    /**
     * Get formatted price
     */
    public function getFormattedPriceAttribute()
    {
        if (!$this->price) {
            return 'Price not available';
        }

        return $this->currency . ' ' . number_format($this->price, 2);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Participant extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'phone_number',
        'name',
        'is_admin',
        'is_business',
        'business_name',
        'catalog_data',
        'catalog_fetched_at',
        'is_verified',
        'joined_at',
    ];

    protected $casts = [
        'is_admin' => 'boolean',
        'is_business' => 'boolean',
        'is_verified' => 'boolean',
        'catalog_data' => 'array',
        'joined_at' => 'datetime',
        'catalog_fetched_at' => 'datetime',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function catalogProducts(): HasMany
    {
        return $this->hasMany(CatalogProduct::class);
    }
}

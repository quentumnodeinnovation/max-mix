<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockExchange extends Model
{
    protected $fillable = [
        'exchange_code',
        'owner_distributor_id',
        'clothing_item_id',
        'quantity',
        'items',
        'wanted_item_note',
        'photos',
        'video_path',
        'status',
        'admin_remark',
        'review_history',
        'payment_details',
        'transport_details',
        'dispatched_at',
        'delivered_at',
        'requester_distributor_id',
        'offered_clothing_item_id',
        'offered_quantity',
        'request_note',
        'completed_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'offered_quantity' => 'integer',
        'items' => 'array',
        'photos' => 'array',
        'review_history' => 'array',
        'dispatched_at' => 'datetime',
        'delivered_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $appends = ['photo_urls', 'video_url'];

    public function getPhotoUrlsAttribute(): array
    {
        $paths = is_array($this->photos) ? $this->photos : [];

        return array_values(array_filter(array_map(function ($path) {
            if (! is_string($path) || $path === '') {
                return null;
            }
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }

            return asset('storage/' . ltrim($path, '/'));
        }, $paths)));
    }

    public function getVideoUrlAttribute(): ?string
    {
        if (empty($this->video_path)) {
            return null;
        }
        if (str_starts_with($this->video_path, 'http://') || str_starts_with($this->video_path, 'https://')) {
            return $this->video_path;
        }

        return asset('storage/' . ltrim($this->video_path, '/'));
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_distributor_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_distributor_id');
    }

    public function clothingItem(): BelongsTo
    {
        return $this->belongsTo(ClothingItem::class, 'clothing_item_id');
    }

    public function offeredClothingItem(): BelongsTo
    {
        return $this->belongsTo(ClothingItem::class, 'offered_clothing_item_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(StockExchangeOffer::class, 'stock_exchange_id')->latest();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DistributorPurchase extends Model
{
    protected $fillable = [
        'purchase_number',
        'distributor_id',
        'order_type',
        'total_items',
        'subtotal_amount',
        'discount_amount',
        'shipping_charge',
        'total_amount',
        'status',
        'status_remark',
        'notes',
        'shipping_address',
        'courier_name',
        'lr_number',
        'expected_delivery_date',
        'bill_number',
        'bill_photo_path',
        'stock_credited',
        'approved_at',
        'shipped_at',
        'delivered_at',
    ];

    protected $casts = [
        'total_items' => 'integer',
        'subtotal_amount' => 'float',
        'discount_amount' => 'float',
        'shipping_charge' => 'float',
        'total_amount' => 'float',
        'stock_credited' => 'boolean',
        'expected_delivery_date' => 'date',
        'approved_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    protected $appends = ['bill_photo_url'];

    public function getBillPhotoUrlAttribute(): ?string
    {
        if (empty($this->bill_photo_path)) {
            return null;
        }
        if (str_starts_with($this->bill_photo_path, 'http://') || str_starts_with($this->bill_photo_path, 'https://')) {
            return $this->bill_photo_path;
        }

        return asset('storage/' . ltrim($this->bill_photo_path, '/'));
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DistributorPurchaseItem::class);
    }

    public function editRequests(): HasMany
    {
        return $this->hasMany(PurchaseEditRequest::class)->latest();
    }

    public function latestEditRequest(): HasOne
    {
        return $this->hasOne(PurchaseEditRequest::class)->latestOfMany();
    }
}

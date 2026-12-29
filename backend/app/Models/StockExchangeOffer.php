<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockExchangeOffer extends Model
{
    protected $fillable = [
        'stock_exchange_id',
        'clothing_item_id',
        'owner_distributor_id',
        'buyer_distributor_id',
        'selected_color',
        'selected_size',
        'quantity',
        'color_size_breakdown',
        'listed_price',
        'offer_price',
        'final_price',
        'status',
        'order_status',
        'delivery_address',
        'lr_number',
        'dispatched_at',
        'delivered_at',
        'last_offered_by',
        'reject_reason',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'color_size_breakdown' => 'array',
        'listed_price' => 'float',
        'offer_price' => 'float',
        'final_price' => 'float',
        'dispatched_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function exchange(): BelongsTo
    {
        return $this->belongsTo(StockExchange::class, 'stock_exchange_id');
    }

    public function clothingItem(): BelongsTo
    {
        return $this->belongsTo(ClothingItem::class, 'clothing_item_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_distributor_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_distributor_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(StockExchangeOfferMessage::class, 'stock_exchange_offer_id')->orderBy('created_at');
    }
}

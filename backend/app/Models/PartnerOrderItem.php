<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerOrderItem extends Model
{
    protected $fillable = [
        'partner_order_id',
        'clothing_item_id',
        'quantity',
        'unit_price',
        'line_total',
        'stock_breakdown',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'float',
        'line_total' => 'float',
        'stock_breakdown' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(PartnerOrder::class, 'partner_order_id');
    }

    public function clothingItem(): BelongsTo
    {
        return $this->belongsTo(ClothingItem::class, 'clothing_item_id');
    }
}

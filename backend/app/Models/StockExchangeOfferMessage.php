<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockExchangeOfferMessage extends Model
{
    protected $fillable = [
        'stock_exchange_offer_id',
        'sender_id',
        'sender_role',
        'action_type',
        'offer_price',
        'message',
    ];

    protected $casts = [
        'offer_price' => 'float',
    ];

    public function offer(): BelongsTo
    {
        return $this->belongsTo(StockExchangeOffer::class, 'stock_exchange_offer_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}

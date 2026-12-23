<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistributorStock extends Model
{
    protected $fillable = ['distributor_id', 'clothing_item_id', 'quantity', 'stock_breakdown'];

    protected $casts = ['quantity' => 'integer', 'stock_breakdown' => 'array'];

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function clothingItem(): BelongsTo
    {
        return $this->belongsTo(ClothingItem::class);
    }
}

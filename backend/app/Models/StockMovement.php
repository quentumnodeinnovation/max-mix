<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'clothing_item_id',
        'from_type',
        'from_id',
        'to_type',
        'to_id',
        'quantity',
        'performed_by',
        'notes',
    ];

    protected $casts = ['quantity' => 'integer'];

    public function clothingItem(): BelongsTo
    {
        return $this->belongsTo(ClothingItem::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}

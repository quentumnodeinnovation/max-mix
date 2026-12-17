<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentStock extends Model
{
    protected $fillable = ['agent_id', 'clothing_item_id', 'quantity'];

    protected $casts = ['quantity' => 'integer'];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function clothingItem(): BelongsTo
    {
        return $this->belongsTo(ClothingItem::class);
    }
}

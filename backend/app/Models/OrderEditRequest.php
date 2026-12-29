<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderEditRequest extends Model
{
    protected $fillable = [
        'partner_order_id',
        'distributor_id',
        'reason',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
        'expires_at',
        'used_at',
        'edit_summary',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(PartnerOrder::class, 'partner_order_id');
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

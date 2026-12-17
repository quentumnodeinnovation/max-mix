<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerFeedback extends Model
{
    protected $table = 'partner_feedbacks';

    protected $fillable = [
        'agent_id',
        'distributor_id',
        'partner_code',
        'subject',
        'review',
        'status',
        'attachment_path',
        'attachment_name',
        'attachment_size',
        'admin_reply',
    ];

    protected $casts = [
        'attachment_size' => 'integer',
    ];

    protected $appends = ['attachment_url'];

    public function getAttachmentUrlAttribute(): ?string
    {
        if (! $this->attachment_path) {
            return null;
        }
        return asset('storage/' . ltrim($this->attachment_path, '/'));
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }
}

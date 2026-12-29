<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class PartnerOrder extends Model
{
    protected $fillable = [
        'order_number',
        'distributor_id',
        'agent_id',
        'order_type',
        'total_items',
        'subtotal_amount',
        'discount_type',
        'discount_value',
        'discount_amount',
        'shipping_charge',
        'total_amount',
        'status',
        'status_remark',
        'expected_delivery_days',
        'approved_at',
        'invoiced_at',
        'dispatched_at',
        'courier_name',
        'lr_number',
        'delivered_at',
        'notes',
        'thumbnail_path',
        'gallery_images',
        'approval_token',
        'partner_approval_status',
        'partner_rejection_reason',
        'partner_approved_at',
        'cancel_request_status',
        'cancel_request_reason',
        'cancel_requested_at',
        'delivery_token',
        'partner_delivery_status',
        'partner_delivery_remark',
        'partner_delivered_at',
    ];

    protected $casts = [
        'total_items' => 'integer',
        'subtotal_amount' => 'float',
        'discount_value' => 'float',
        'discount_amount' => 'float',
        'shipping_charge' => 'float',
        'total_amount' => 'float',
        'expected_delivery_days' => 'integer',
        'approved_at' => 'datetime',
        'invoiced_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'delivered_at' => 'datetime',
        'partner_approved_at' => 'datetime',
        'cancel_requested_at' => 'datetime',
        'partner_delivered_at' => 'datetime',
        'gallery_images' => 'array',
    ];

    protected $appends = ['thumbnail_url', 'gallery_urls', 'approval_url', 'delivery_confirm_url'];

    protected static function booted(): void
    {
        static::creating(function (PartnerOrder $order) {
            if (empty($order->approval_token)) {
                $order->approval_token = Str::random(32);
            }
            if (empty($order->delivery_token)) {
                $order->delivery_token = Str::random(32);
            }
        });
    }

    public function getApprovalUrlAttribute(): ?string
    {
        if (empty($this->approval_token)) {
            return null;
        }
        return url('/partner-order/approve/' . $this->approval_token);
    }

    public function getDeliveryConfirmUrlAttribute(): ?string
    {
        if (empty($this->delivery_token)) {
            return null;
        }
        return url('/partner-order/delivery/' . $this->delivery_token);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if (empty($this->thumbnail_path)) {
            return null;
        }
        if (str_starts_with($this->thumbnail_path, 'http://') || str_starts_with($this->thumbnail_path, 'https://')) {
            return $this->thumbnail_path;
        }

        return asset('storage/' . ltrim($this->thumbnail_path, '/'));
    }

    public function getGalleryUrlsAttribute(): array
    {
        $paths = is_array($this->gallery_images) ? $this->gallery_images : [];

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

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PartnerOrderItem::class);
    }

    public function editRequests(): HasMany
    {
        return $this->hasMany(OrderEditRequest::class)->latest();
    }

    public function latestEditRequest(): HasOne
    {
        return $this->hasOne(OrderEditRequest::class)->latestOfMany();
    }

    /**
     * Compute effective delay state: 'over_delayed', 'delayed', or null.
     */
    public function computedDelayLevel(): ?string
    {
        $raw = strtolower((string) $this->status);
        if ($raw === 'over_delayed') {
            return 'over_delayed';
        }
        if ($raw === 'delayed') {
            return 'delayed';
        }
        if (! in_array($raw, ['approved', 'confirmed', 'invoiced'], true)) {
            return null;
        }

        $baseTime = $this->approved_at ?? $this->created_at;
        if (! $baseTime) {
            return null;
        }

        if (($this->order_type ?? 'ready') === 'forward') {
            $days = (int) ($this->expected_delivery_days ?? 0);
            if ($days <= 0) {
                return null;
            }
            $dueAt = $baseTime->copy()->addDays($days);
            if (now()->greaterThan($dueAt->copy()->addHours(24))) {
                return 'over_delayed';
            }
            if (now()->greaterThan($dueAt)) {
                return 'delayed';
            }
            return null;
        }

        $hours = $baseTime->diffInHours(now());
        if ($hours >= 48) {
            return 'over_delayed';
        }
        if ($hours >= 24) {
            return 'delayed';
        }

        return null;
    }

    public function computedProfit(): float
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('clothingItem')->get();
        $cost = 0.0;
        $mrpMargin = 0.0;

        foreach ($items as $item) {
            $qty = (int) $item->quantity;
            $unit = (float) $item->unit_price;
            $wholesale = (float) ($item->clothingItem?->wholesale_price ?? $unit);
            $mrp = (float) ($item->clothingItem?->mrp ?? $unit);
            $cost += $qty * $wholesale;
            $mrpMargin += $qty * max(0.0, $mrp - $unit);
        }

        $revenue = (float) $this->total_amount;
        if ($revenue > $cost) {
            return round($revenue - $cost, 2);
        }

        return round(max(0.0, $mrpMargin - (float) $this->discount_amount), 2);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agent extends Model
{
    protected $fillable = [
        'agent_code',
        'serial_number_1',
        'serial_number_2',
        'distributor_id',
        'tracking_session_id',
        'shop_name',
        'owner_name',
        'aadhaar_number',
        'phone',
        'secondary_phone',
        'email',
        'address',
        'address_line_2',
        'city',
        'pincode',
        'district',
        'state',
        'gst_number',
        'pan_number',
        'latitude',
        'longitude',
        'shop_photo',
        'shop_inside_photo',
        'selfie_photo',
        'distance_radius_checked_m',
        'is_within_geofence',
        'distance_from_distributor_km',
        'nearest_conflict_agent_id',
        'nearest_conflict_distance_m',
        'verification_status',
        'approval_status',
        'status',
        'is_partner',
        'partner_code',
        'partner_type',
        'partner_added_at',
        'admin_remark',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'distance_radius_checked_m' => 'integer',
        'is_within_geofence' => 'boolean',
        'is_partner' => 'boolean',
        'distance_from_distributor_km' => 'float',
        'nearest_conflict_distance_m' => 'float',
        'approved_at' => 'datetime',
        'partner_added_at' => 'datetime',
    ];

    protected $appends = ['shop_photo_url', 'shop_inside_photo_url', 'selfie_photo_url', 'geofence_status'];

    public function getShopPhotoUrlAttribute(): ?string
    {
        if (! $this->shop_photo) {
            return null;
        }
        if (str_starts_with($this->shop_photo, 'http://') || str_starts_with($this->shop_photo, 'https://')) {
            return $this->shop_photo;
        }

        return asset('storage/' . ltrim($this->shop_photo, '/'));
    }

    public function getShopInsidePhotoUrlAttribute(): ?string
    {
        $photo = $this->shop_inside_photo ?: $this->selfie_photo;
        if (! $photo) {
            return null;
        }
        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
            return $photo;
        }

        return asset('storage/' . ltrim($photo, '/'));
    }

    public function getSelfiePhotoUrlAttribute(): ?string
    {
        if (! $this->selfie_photo) {
            return null;
        }
        if (str_starts_with($this->selfie_photo, 'http://') || str_starts_with($this->selfie_photo, 'https://')) {
            return $this->selfie_photo;
        }

        return asset('storage/' . ltrim($this->selfie_photo, '/'));
    }

    public function getGeofenceStatusAttribute(): string
    {
        return ($this->is_within_geofence && $this->verification_status !== 'conflict') ? 'green' : 'yellow';
    }

    public function getCalculatedDistanceKmAttribute(): float
    {
        if ($this->distance_from_distributor_km !== null) {
            return (float) $this->distance_from_distributor_km;
        }

        $distLat = $this->distributor?->latitude;
        $distLng = $this->distributor?->longitude;
        if ($distLat !== null && $distLng !== null && $this->latitude && $this->longitude) {
            $earthRadiusKm = 6371;
            $dLat = deg2rad($this->latitude - $distLat);
            $dLon = deg2rad($this->longitude - $distLng);
            $a = sin($dLat / 2) * sin($dLat / 2) +
                cos(deg2rad($distLat)) * cos(deg2rad($this->latitude)) *
                sin($dLon / 2) * sin($dLon / 2);
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            return round($earthRadiusKm * $c, 2);
        }

        return 0.0;
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function trackingSession(): BelongsTo
    {
        return $this->belongsTo(TrackingSession::class);
    }

    public function nearestConflictAgent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'nearest_conflict_agent_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(AgentDiscussion::class)->orderBy('created_at')->orderBy('id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(AgentStock::class);
    }
}

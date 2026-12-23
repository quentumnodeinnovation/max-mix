<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'distributor_code',
    'territory_name',
    'shop_name',
    'shop_address',
    'pincode',
    'city',
    'district',
    'state',
    'radius_km',
    'coverage_polygon',
    'latitude',
    'longitude',
    'documents',
    'assigned_radius_m',
    'sales_target',
    'phone',
    'avatar',
    'is_active',
    'is_verified',
    'verified_at',
    'last_login_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'assigned_radius_m' => 'integer',
            'radius_km' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'documents' => 'array',
            'coverage_polygon' => 'array',
        ];
    }

    public function getRadiusKmAttribute(): float
    {
        if (isset($this->attributes['radius_km']) && (float) $this->attributes['radius_km'] > 0) {
            return (float) $this->attributes['radius_km'];
        }
        if (! empty($this->assigned_radius_m) && $this->assigned_radius_m > 0) {
            return round($this->assigned_radius_m / 1000, 1);
        }
        return 50.0;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function trackingSessions(): HasMany
    {
        return $this->hasMany(TrackingSession::class, 'distributor_id');
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class, 'distributor_id');
    }

    public function distributorStocks(): HasMany
    {
        return $this->hasMany(DistributorStock::class, 'distributor_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDistributor(): bool
    {
        return $this->role === 'distributor';
    }

    public function isStaffOrAdmin(): bool
    {
        return in_array($this->role, ['admin', 'staff'], true);
    }

    public function effectiveRadiusMeters(): int
    {
        if ($this->assigned_radius_m && $this->assigned_radius_m > 0) {
            return $this->assigned_radius_m;
        }

        return AppSetting::getInt('agent_min_distance_m', 500);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            if ($part !== '') {
                $letters .= strtoupper(substr($part, 0, 1));
            }
        }

        return $letters !== '' ? $letters : 'MM';
    }

    public function avatarUrl(): ?string
    {
        if (! empty($this->avatar)) {
            if (str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')) {
                return $this->avatar;
            }
            if (file_exists(public_path($this->avatar))) {
                return asset($this->avatar);
            }
        }

        return null;
    }
}

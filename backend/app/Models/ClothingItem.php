<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClothingItem extends Model
{
    protected $fillable = [
        'sku',
        'name',
        'description',
        'category',
        'style',
        'fabric',
        'fit',
        'size',
        'size_ratios',
        'size_ratio_details',
        'color',
        'colors',
        'color_variants',
        'color_mode',
        'min_colors',
        'wholesale_price',
        'mrp',
        'unit',
        'stock_type',
        'forward_delivery_days',
        'forward_status',
        'factory_stock',
        'pieces_per_set',
        'min_qty',
        'image_path',
        'gallery_images',
        'insta_link',
        'is_active',
        'show_on_home',
    ];

    protected $casts = [
        'wholesale_price' => 'float',
        'mrp' => 'float',
        'factory_stock' => 'integer',
        'forward_delivery_days' => 'integer',
        'pieces_per_set' => 'integer',
        'min_qty' => 'integer',
        'min_colors' => 'integer',
        'size_ratios' => 'array',
        'size_ratio_details' => 'array',
        'colors' => 'array',
        'color_variants' => 'array',
        'gallery_images' => 'array',
        'is_active' => 'boolean',
        'show_on_home' => 'boolean',
    ];

    protected $appends = ['image_url', 'gallery_urls', 'color_variant_items'];

    public function getImageUrlAttribute(): ?string
    {
        if (empty($this->image_path)) {
            return null;
        }
        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return asset('storage/' . ltrim($this->image_path, '/'));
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

    public function getColorVariantItemsAttribute(): array
    {
        $raw = is_array($this->color_variants) ? $this->color_variants : [];

        return array_values(array_filter(array_map(function ($entry) {
            if (! is_array($entry)) {
                return null;
            }
            $name = trim((string) ($entry['name'] ?? ''));
            if ($name === '') {
                return null;
            }
            $path = trim((string) ($entry['image_path'] ?? ''));
            $imageUrl = null;
            if ($path !== '') {
                $imageUrl = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
                    ? $path
                    : asset('storage/' . ltrim($path, '/'));
            }

            return [
                'name' => $name,
                'code' => trim((string) ($entry['code'] ?? '')),
                'group' => trim((string) ($entry['group'] ?? '')),
                'image_path' => $path,
                'image_url' => $imageUrl,
            ];
        }, $raw)));
    }

    public function distributorStocks(): HasMany
    {
        return $this->hasMany(DistributorStock::class);
    }

    public function agentStocks(): HasMany
    {
        return $this->hasMany(AgentStock::class);
    }
}

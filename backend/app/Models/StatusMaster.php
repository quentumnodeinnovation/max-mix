<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusMaster extends Model
{
    protected $fillable = [
        'module',
        'code',
        'label',
        'color',
        'bg_color',
        'icon',
        'requires_remark',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'requires_remark' => 'boolean',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public static function forModule(string $module, bool $activeOnly = true)
    {
        $query = static::where('module', strtolower($module))
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->get();
    }
}

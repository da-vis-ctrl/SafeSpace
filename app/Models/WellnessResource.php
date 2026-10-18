<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Managed by admins. SAFETY: only verified items should be shown without a "sample" label. */
class WellnessResource extends Model
{
    use HasFactory;

    protected $fillable = [
        'category', 'title', 'description', 'body', 'phone', 'url',
        'is_verified', 'show_in_crisis_panel', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'show_in_crisis_panel' => 'boolean',
            'is_active' => 'boolean',
            'is_seed' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order');
    }

    /** Contacts for the always-visible crisis panel. */
    public function scopeCrisisPanel(Builder $query): void
    {
        $query->active()->where('show_in_crisis_panel', true);
    }
}
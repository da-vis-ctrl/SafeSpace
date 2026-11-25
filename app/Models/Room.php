<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    /** Admin-managed fields. is_seed is set only by seeders. */
    protected $fillable = ['slug', 'name', 'description', 'is_active', 'sort_order', 'season_starts_on', 'season_ends_on'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'season_starts_on' => 'date',
            'season_ends_on' => 'date',
            'is_seed' => 'boolean',
        ];
    }

    /** URLs use the readable slug: /rooms/academic-stress */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function tips(): HasMany
    {
        return $this->hasMany(RoomTip::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /** Only rooms an admin has switched on, and (for seasonal rooms) that are inside their season. */
    public function scopeActive(Builder $query): void
    {
        $today = now()->toDateString();

        $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('season_starts_on')->orWhereDate('season_starts_on', '<=', $today))
            ->where(fn ($q) => $q->whereNull('season_ends_on')->orWhereDate('season_ends_on', '>=', $today))
            ->orderBy('sort_order');
    }

    /** Open for reading and writing right now. */
    public function isOpen(): bool
    {
        return $this->is_active
            && (! $this->season_starts_on || $this->season_starts_on->lte(now()->startOfDay()))
            && (! $this->season_ends_on || $this->season_ends_on->gte(now()->startOfDay()));
    }

    public function isSeasonal(): bool
    {
        return $this->season_starts_on !== null || $this->season_ends_on !== null;
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A short tip from the counselling team, shown at the top of a room. Written by counsellors only. */
class RoomTip extends Model
{
    protected $fillable = ['room_id', 'body'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_seed' => 'boolean'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Tips for one room, plus the ones meant for every room. */
    public function scopeFor(Builder $query, Room $room): void
    {
        $query->where('is_active', true)->where(fn ($q) => $q->whereNull('room_id')->orWhere('room_id', $room->id))->latest();
    }
}

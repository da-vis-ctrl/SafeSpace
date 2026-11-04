<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Workshops, support groups and activities, posted by counsellors and admins. */
class WellnessEvent extends Model
{
    use HasUlids;

    protected $fillable = ['title', 'description', 'category', 'location', 'starts_at', 'ends_at', 'campus_id', 'is_published'];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_published' => 'boolean',
            'is_seed' => 'boolean',
        ];
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function organiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organiser_id');
    }

    /** PRIVACY: used for counts and for a student's own "I'm interested". Never listed. */
    public function interestedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_interests')->withTimestamps();
    }

    /** Published events that haven't finished yet. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(fn (Builder $q) => $q->where('ends_at', '>=', now())
                ->orWhere(fn (Builder $q) => $q->whereNull('ends_at')->where('starts_at', '>=', now()->subHours(2))))
            ->orderBy('starts_at');
    }

    public function categoryLabel(): string
    {
        return config('safespace.event_categories.' . $this->category, 'Event');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;

/**
 * Workshops, support groups and activities. Posted by counsellors and admins (public straight away)
 * or by students (public only after a moderator approves them).
 */
class WellnessEvent extends Model
{
    use HasUlids;

    protected $fillable = ['title', 'description', 'category', 'location', 'starts_at', 'ends_at', 'campus_id', 'is_published', 'contact_phone', 'contact_name'];

    protected static function booted(): void
    {
        // A poster belongs to its event: when the event goes, the file goes too.
        static::deleting(function (WellnessEvent $event) {
            if ($event->poster_path) {
                Storage::disk('local')->delete($event->poster_path);
            }
        });
    }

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
            'is_community' => 'boolean',
            'reviewed_at' => 'datetime',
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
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
            ->where('approval', 'approved')
            ->where(fn (Builder $q) => $q->where('ends_at', '>=', now())
                ->orWhere(fn (Builder $q) => $q->whereNull('ends_at')->where('starts_at', '>=', now()->subHours(2))))
            ->orderBy('starts_at');
    }

    /** Events waiting for a moderator. */
    public function scopePendingReview(Builder $query): void
    {
        $query->where('approval', 'pending')->orderBy('created_at');
    }

    /** Public: published AND (if a student posted it) approved. Everything that shows an event checks this. */
    public function isVisible(): bool
    {
        return $this->is_published && $this->approval === 'approved';
    }

    /** One tap to dial the enquiries number (digits and + only). */
    public function contactTel(): ?string
    {
        $digits = preg_replace('/[^0-9+]/', '', (string) $this->contact_phone);

        return $digits !== '' ? 'tel:' . $digits : null;
    }

    public function hasPoster(): bool
    {
        return $this->poster_path !== null;
    }

    public function categoryLabel(): string
    {
        return config('safespace.event_categories.' . $this->category, 'Event');
    }
}

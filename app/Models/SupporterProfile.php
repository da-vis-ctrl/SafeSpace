<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A peer supporter's or mentor's public profile.
 * is_verified is set ONLY by a counsellor, and is reset whenever the story or credentials change.
 */
class SupporterProfile extends Model
{
    use HasUlids;

    protected $fillable = ['kind', 'display_name', 'headline', 'story', 'credentials', 'topics', 'accepting_chats'];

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
            'topics' => 'array',
            'accepting_chats' => 'boolean',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'is_seed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** What students see in the directory: verified profiles of active supporters only. */
    public function scopeListed(Builder $query): void
    {
        $query->where('is_verified', true)
            ->whereHas('user', fn (Builder $q) => $q->where('status', 'active')
                ->whereIn('role', [Role::PeerSupporter->value, Role::Counsellor->value]));
    }

    /** The name students see: the real name only if the supporter chose to share it. */
    public function shownName(): string
    {
        return $this->display_name ?: $this->user->alias;
    }

    public function kindLabel(): string
    {
        if ($this->user?->hasRole(Role::Counsellor)) {
            return 'Counsellor';
        }

        return $this->kind === 'mentor' ? 'Mentor' : 'Peer supporter';
    }

    public function canTakeChats(): bool
    {
        return $this->is_verified && $this->accepting_chats && $this->user?->status === 'active';
    }
}

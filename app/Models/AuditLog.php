<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * SECURITY: append-only. Entries can be created but never edited or deleted,
 * so nobody can quietly remove evidence of what they did.
 */
class AuditLog extends Model
{
    const UPDATED_AT = null; // only created_at

    protected $fillable = ['actor_id', 'action', 'target_type', 'target_id', 'reason'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit logs cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Audit logs cannot be deleted.'));
    }

    /** One easy way to log an action, e.g. AuditLog::record($moderator, 'POST_HIDDEN', $post, 'Harassment'). */
    public static function record(?User $actor, string $action, ?Model $target = null, ?string $reason = null): self
    {
        return static::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'target_type' => $target ? class_basename($target) : null,
            'target_id' => $target?->getKey(),
            'reason' => $reason,
        ]);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
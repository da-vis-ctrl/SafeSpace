<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * PRIVATE: seen by the two people in the chat. A single message is shown to a counsellor only when the
 * safety check flags it, and to a moderator only when someone in the chat reports it.
 * Deleted automatically after the retention period (PLACEHOLDER until the DPIA sets it).
 */
class ChatMessage extends Model
{
    use HasUlids, MassPrunable;

    protected $fillable = ['body'];

    protected $hidden = ['body'];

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
        return ['body' => 'encrypted', 'is_seed' => 'boolean', 'is_removed' => 'boolean'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    /** Run daily by "php artisan model:prune". */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays((int) config('safespace.chat.retention_days', 180)));
    }
}

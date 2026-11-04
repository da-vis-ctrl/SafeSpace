<?php

namespace App\Models;

use App\Enums\SafetyLevel;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * A flag raised by the safety scorer.
 * PRIVACY: never reveals identity on its own. Journals can NEVER be a source.
 */
class SafetyEvent extends Model
{
    use HasUlids;

    protected $fillable = ['level', 'score'];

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
            'level' => SafetyLevel::class,
            'score' => 'integer',
            'handled_at' => 'datetime',
            'is_seed' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Second line of defence for CS-07: refuse anything not on the screened list.
        static::saving(function (SafetyEvent $event) {
            if (! in_array($event->source_type, config('safespace.safety.screened_sources'), true)) {
                throw new LogicException("Safety screening is not allowed for [{$event->source_type}].");
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The flagged post, comment or counselling request. */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
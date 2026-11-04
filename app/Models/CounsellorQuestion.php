<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A question for the "Ask a counsellor" board.
 *
 * PRIVACY: who asked is never shown, to anyone but the student themself.
 * The original wording (body) is private; other students only see public_question.
 */
class CounsellorQuestion extends Model
{
    use HasUlids;

    protected $fillable = ['topic', 'body'];

    protected $hidden = ['user_id', 'body', 'note_to_student', 'answered_by'];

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
            'body' => 'encrypted',
            'note_to_student' => 'encrypted',
            'answered_at' => 'datetime',
        ];
    }

    public function asker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function answerer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'answered')->whereNotNull('answered_at');
    }

    public function isPublished(): bool
    {
        return $this->status === 'answered';
    }

    public function topicLabel(): ?string
    {
        return $this->topic ? config('safespace.supporter_topics.' . $this->topic) : null;
    }
}

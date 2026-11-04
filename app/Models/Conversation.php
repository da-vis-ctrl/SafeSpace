<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A one-to-one chat between a student and a peer supporter or mentor.
 * PRIVATE: only these two people can open it. A student always starts it.
 */
class Conversation extends Model
{
    use HasUlids;

    protected $fillable = [];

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
            'ended_at' => 'datetime',
            'blocked_by_student' => 'boolean',
            'last_message_at' => 'datetime',
            'student_read_at' => 'datetime',
            'supporter_read_at' => 'datetime',
            'is_seed' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function supporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supporter_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->oldest();
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function involves(User $user): bool
    {
        return in_array($user->id, [(int) $this->student_id, (int) $this->supporter_id], true);
    }

    public function otherPerson(User $user): ?User
    {
        return (int) $this->student_id === $user->id ? $this->supporter : $this->student;
    }

    /** Has the other person written since this person last opened the chat? */
    public function isUnreadFor(User $user): bool
    {
        if (! $this->last_message_at) {
            return false;
        }

        $readAt = (int) $this->student_id === $user->id ? $this->student_read_at : $this->supporter_read_at;

        return $readAt === null || $this->last_message_at->gt($readAt);
    }
}

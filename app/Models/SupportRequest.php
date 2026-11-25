<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PRIVACY: visible to the student who made it and the assigned counsellor only.
 * identity_disclosed, counsellor, status and priority are NEVER filled from a form.
 */
class SupportRequest extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = ['topic', 'message', 'preferred_mode'];

    protected $hidden = ['message', 'session_phone'];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'message' => 'encrypted',
            'session_phone' => 'encrypted',
            'booked_directly' => 'boolean',
            'identity_disclosed' => 'boolean',
            'scheduled_for' => 'datetime',
            'closed_at' => 'datetime',
            'is_seed' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function counsellor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counsellor_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function messages(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SupportRequestMessage::class)->oldest();
    }

    /** Still being worked on (not closed or cancelled). */
    public function isOpen(): bool
    {
        return ! in_array($this->status, ['closed', 'cancelled'], true);
    }

    public function endsAt(): ?\Illuminate\Support\Carbon
    {
        return $this->scheduled_for?->copy()->addMinutes($this->duration_minutes ?? 45);
    }

    /** A live, booked session (not yet over, not cancelled). */
    public function isBookedSession(): bool
    {
        return $this->booked_directly && $this->status === 'scheduled' && $this->scheduled_for !== null;
    }

    /** The video link is shown to the student only from a few minutes before the session until shortly after it ends. */
    public function canJoinNow(): bool
    {
        if (! $this->isBookedSession() || ! $this->meeting_url) {
            return false;
        }

        $opens = $this->scheduled_for->copy()->subMinutes((int) config('safespace.booking.join_minutes_before', 10));

        return now()->between($opens, $this->endsAt()->addMinutes(30));
    }

    /** Free the slot and clear anything private that was only needed for the session. */
    public function releaseSession(): void
    {
        $this->forceFill(['slot_key' => null, 'session_phone' => null]);
    }

    public function statusLabel(): string
    {
        return config('safespace.support_request.status_labels.' . $this->status, ucfirst((string) $this->status));
    }
}
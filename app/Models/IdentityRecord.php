<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PRIVACY: identity data kept apart from all platform activity.
 * Moderators and admins must never be given access to this model.
 */
class IdentityRecord extends Model
{
    /** Only the contact email can be filled; verification fields are set by the system. */
    protected $fillable = ['contact_email'];

    protected $hidden = ['reg_number_hash', 'contact_email'];

    protected function casts(): array
    {
        return [
            'contact_email' => 'encrypted',   // stored scrambled with APP_KEY
            'student_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
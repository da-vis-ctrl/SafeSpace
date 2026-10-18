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

    protected $hidden = ['message'];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'message' => 'encrypted',
            'identity_disclosed' => 'boolean',
            'scheduled_for' => 'datetime',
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
}
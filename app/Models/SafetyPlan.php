<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PRIVATE: owner only. Every section is encrypted and never screened.
 * The sections are a PLACEHOLDER template until the counselling office approves the wording.
 */
class SafetyPlan extends Model
{
    public const SECTIONS = ['warning_signs', 'coping_steps', 'distractions', 'people', 'professionals', 'safe_place', 'reasons'];

    protected $fillable = self::SECTIONS;

    protected $hidden = self::SECTIONS;

    protected function casts(): array
    {
        return array_fill_keys(self::SECTIONS, 'encrypted');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isEmpty(): bool
    {
        return collect(self::SECTIONS)->every(fn ($section) => blank($this->{$section}));
    }
}

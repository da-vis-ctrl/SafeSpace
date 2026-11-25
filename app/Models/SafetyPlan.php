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

    protected $fillable = [...self::SECTIONS, 'trusted_name', 'trusted_phone'];

    protected $hidden = [...self::SECTIONS, 'trusted_name', 'trusted_phone'];

    protected function casts(): array
    {
        return array_fill_keys([...self::SECTIONS, 'trusted_name', 'trusted_phone'], 'encrypted');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** A text-message link that opens the student's own messaging app with a ready-made note. Nothing goes through SafeSpace. */
    public function trustedSmsHref(): ?string
    {
        $digits = preg_replace('/[^0-9+]/', '', (string) $this->trusted_phone);

        return $digits !== '' ? 'sms:' . $digits . '?&body=' . rawurlencode("Hi, I'm not doing okay right now. Can you call me or check on me?") : null;
    }

    public function trustedTelHref(): ?string
    {
        $digits = preg_replace('/[^0-9+]/', '', (string) $this->trusted_phone);

        return $digits !== '' ? 'tel:' . $digits : null;
    }

    public function hasTrustedPerson(): bool
    {
        return filled($this->trusted_phone);
    }

    public function isEmpty(): bool
    {
        return collect(self::SECTIONS)->every(fn ($section) => blank($this->{$section}));
    }
}

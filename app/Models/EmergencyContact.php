<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PRIVACY: owner-set and OPTIONAL. Both fields are stored encrypted. Not verified: nobody is told it is correct, and
 * counsellors are told so. The only way staff can read it is Counsellor\EmergencyContactController, which logs it.
 */
class EmergencyContact extends Model
{
    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'school' => 'encrypted',
            'consented_at' => 'datetime',
            'is_seed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** One tap to dial (digits and + only). */
    public function telHref(): ?string
    {
        $digits = preg_replace('/[^0-9+]/', '', (string) $this->phone);

        return $digits !== '' ? 'tel:' . $digits : null;
    }
}

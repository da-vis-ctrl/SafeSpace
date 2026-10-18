<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PRIVACY: owner only, with no exceptions. Never screened, never moderated.
 * title and body are hidden from arrays/JSON so they can't leak by accident;
 * the owner's own page reads them directly.
 */
class JournalEntry extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = ['title', 'body'];

    protected $hidden = ['title', 'body'];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'title' => 'encrypted',
            'body' => 'encrypted',
            'is_seed' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
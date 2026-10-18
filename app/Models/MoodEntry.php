<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** PRIVACY: owner only. */
class MoodEntry extends Model
{
    use HasFactory;

    protected $fillable = ['mood', 'note', 'entry_date'];

    protected $hidden = ['note'];

    protected function casts(): array
    {
        return [
            'mood' => 'integer',
            'note' => 'encrypted',     // stored scrambled with APP_KEY
            'entry_date' => 'date',
            'is_seed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
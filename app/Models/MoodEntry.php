<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** PRIVACY: owner only. Notes and feelings are encrypted. */
class MoodEntry extends Model
{
    use HasFactory;

    // user_id is deliberately NOT here: the server sets it, never the form.
    protected $fillable = ['mood', 'feelings', 'note', 'entry_date'];

    protected $hidden = ['note', 'feelings'];

    protected function casts(): array
    {
        return [
            'mood' => 'integer',
            'feelings' => 'encrypted:array',  // a list like ["anxious","tired"], stored scrambled
            'note' => 'encrypted',            // stored scrambled with APP_KEY
            'entry_date' => 'date',
            'is_seed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
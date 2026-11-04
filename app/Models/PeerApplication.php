<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Read by the applicant and by counsellors (who approve peer supporters). Never public. */
class PeerApplication extends Model
{
    use HasUlids;

    protected $fillable = ['motivation', 'experience', 'availability'];

    protected $hidden = ['motivation', 'experience'];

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
            'motivation' => 'encrypted',
            'experience' => 'encrypted',
            'reviewed_at' => 'datetime',
            'is_seed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

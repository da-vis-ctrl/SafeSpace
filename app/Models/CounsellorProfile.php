<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How a counsellor presents themselves to students. Counsellors are staff, so the name they choose is shown;
 * students remain pseudonymous. Only listed profiles are visible to students.
 */
class CounsellorProfile extends Model
{
    use HasUlids;

    protected $fillable = ['display_name', 'title', 'bio', 'specialties', 'languages', 'meeting_url', 'office_note', 'modes', 'session_minutes', 'min_notice_hours', 'max_days_ahead', 'is_listed'];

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
        return ['modes' => 'array', 'is_listed' => 'boolean', 'is_seed' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeListed(Builder $query): void
    {
        $query->where('is_listed', true)->whereHas('user', fn ($q) => $q->where('role', 'counsellor'));
    }

    public function offers(string $mode): bool
    {
        return in_array($mode, $this->modes ?? [], true);
    }
}

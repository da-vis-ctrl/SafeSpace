<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingCompletion extends Model
{
    protected function casts(): array
    {
        return ['passed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** How many modules the academy has. */
    public static function moduleCount(): int
    {
        return count(config('training.modules'));
    }

    public static function modulesPassedBy(User $user): int
    {
        return static::where('user_id', $user->id)->whereNotNull('passed_at')->count();
    }

    public static function hasFinished(User $user): bool
    {
        return static::modulesPassedBy($user) >= static::moduleCount();
    }
}

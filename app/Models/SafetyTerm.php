<?php

namespace App\Models;

use App\Enums\SafetyLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/** Managed by admins together with the counselling office. */
class SafetyTerm extends Model
{
    protected $fillable = ['phrase', 'language', 'level', 'weight', 'is_active'];

    protected function casts(): array
    {
        return [
            'level' => SafetyLevel::class,
            'weight' => 'integer',
            'is_placeholder' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Always store phrases trimmed and in lower case, so matching ignores capitals. */
    protected function phrase(): Attribute
    {
        return Attribute::make(set: fn (string $value) => mb_strtolower(trim($value)));
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
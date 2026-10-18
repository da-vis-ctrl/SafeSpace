<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consent extends Model
{
    public $timestamps = false; // we use accepted_at / withdrawn_at instead

    protected $fillable = ['document', 'version', 'accepted_at'];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

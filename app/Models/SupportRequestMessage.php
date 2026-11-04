<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** CONFIDENTIAL: seen only by the student who made the request and the assigned counsellor. */
class SupportRequestMessage extends Model
{
    protected $fillable = ['body'];

    protected $hidden = ['body'];

    protected function casts(): array
    {
        return ['body' => 'encrypted'];
    }

    public function supportRequest(): BelongsTo
    {
        return $this->belongsTo(SupportRequest::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}

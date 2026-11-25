<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgrammeProgress extends Model
{
    protected $table = 'programme_progress';

    protected function casts(): array
    {
        return ['done_at' => 'datetime'];
    }
}

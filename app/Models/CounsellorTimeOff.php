<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CounsellorTimeOff extends Model
{
    protected $table = 'counsellor_time_off';

    protected $fillable = ['on_date'];

    protected function casts(): array
    {
        return ['on_date' => 'date'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CounsellorAvailability extends Model
{
    protected $table = 'counsellor_availabilities';

    protected $fillable = ['weekday', 'start_time', 'end_time'];

    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
}

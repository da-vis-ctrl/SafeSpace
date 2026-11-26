<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Looks up which key date (if any) falls in a given week. See config/academic_calendar.php. */
final class AcademicCalendar
{
    /** The label of the first key date that overlaps the week starting on $weekStart, or null. */
    public static function labelForWeek(Carbon $weekStart): ?string
    {
        $start = $weekStart->copy()->startOfDay();
        $end = $weekStart->copy()->endOfWeek();

        foreach (config('academic_calendar.periods', []) as [$label, $from, $to]) {
            if (Carbon::parse($from)->startOfDay()->lte($end) && Carbon::parse($to)->endOfDay()->gte($start)) {
                return $label;
            }
        }

        return null;
    }
}

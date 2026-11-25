<?php

namespace App\Services;

use App\Models\CounsellorAvailability;
use App\Models\CounsellorProfile;
use App\Models\CounsellorTimeOff;
use App\Models\SupportRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Works out which times a counsellor can be booked: their weekly hours, minus days off, minus sessions already
 * booked, and nothing sooner than their minimum notice. The database still has the last word (slot_key is unique).
 */
class SlotFinder
{
    /** @return Collection<string, Collection<int, Carbon>> keyed by date (Y-m-d) */
    public function forProfile(CounsellorProfile $profile): Collection
    {
        $now = now();
        $earliest = $now->copy()->addHours($profile->min_notice_hours);
        $lastDay = $now->copy()->startOfDay()->addDays($profile->max_days_ahead);
        $length = max(15, (int) $profile->session_minutes);

        $rules = CounsellorAvailability::where('user_id', $profile->user_id)->get()->groupBy('weekday');
        $off = CounsellorTimeOff::where('user_id', $profile->user_id)->get()->map(fn ($d) => $d->on_date->toDateString())->all();
        $booked = SupportRequest::where('counsellor_id', $profile->user_id)->where('status', 'scheduled')->whereNotNull('slot_key')
            ->where('scheduled_for', '>=', $now->copy()->startOfDay())->get(['scheduled_for', 'duration_minutes']);

        $days = collect();

        for ($day = $now->copy()->startOfDay(); $day->lte($lastDay); $day->addDay()) {
            if (in_array($day->toDateString(), $off, true)) {
                continue;
            }

            $starts = collect();
            foreach ($rules->get($day->dayOfWeekIso, collect()) as $rule) {
                $cursor = $day->copy()->setTimeFromTimeString($rule->start_time);
                $end = $day->copy()->setTimeFromTimeString($rule->end_time);

                while ($cursor->copy()->addMinutes($length)->lte($end)) {
                    $slotEnd = $cursor->copy()->addMinutes($length);
                    $taken = $booked->contains(fn ($b) => $b->scheduled_for->lt($slotEnd) && $b->scheduled_for->copy()->addMinutes($b->duration_minutes ?? $length)->gt($cursor));

                    if ($cursor->gte($earliest) && ! $taken) {
                        $starts->push($cursor->copy());
                    }
                    $cursor->addMinutes($length);
                }
            }

            if ($starts->isNotEmpty()) {
                $days->put($day->toDateString(), $starts->unique(fn ($s) => $s->timestamp)->sortBy(fn ($s) => $s->timestamp)->values());
            }
        }

        return $days;
    }

    public function isAvailable(CounsellorProfile $profile, Carbon $start): bool
    {
        return $this->forProfile($profile)->get($start->toDateString(), collect())->contains(fn ($s) => $s->equalTo($start));
    }

    /** The key the database keeps unique: one counsellor, one start time. */
    public static function key(int $counsellorId, Carbon $start): string
    {
        return $counsellorId . '|' . $start->copy()->utc()->format('Y-m-d H:i');
    }
}

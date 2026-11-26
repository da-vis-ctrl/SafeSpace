<?php

namespace App\Services;

use App\Models\MoodEntry;
use App\Models\Post;
use App\Models\Room;
use App\Models\SafetyEvent;
use App\Models\SupportRequest;
use App\Models\WellnessEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Anonymous, aggregated numbers for admins and the counselling office.
 *
 * PRIVACY: nothing here names or links to a student. Any figure that comes from fewer
 * than `insights.min_group_size` different students is replaced by null ("too few to
 * show"), so a small number can't point back to someone. Only counts, averages and
 * dates are read: never text, notes, journals or messages.
 */
class Insights
{
    private int $min;

    private int $weeks;

    public function __construct()
    {
        $this->min = max(2, (int) config('safespace.insights.min_group_size', 10));
        $this->weeks = max(4, (int) config('safespace.insights.weeks', 12));
    }

    public function minGroupSize(): int
    {
        return $this->min;
    }

    public function weeks(): int
    {
        return $this->weeks;
    }

    /** Monday of each week, oldest first. */
    private function weekStarts(): Collection
    {
        $first = now()->startOfWeek()->subWeeks($this->weeks - 1);

        return collect(range(0, $this->weeks - 1))->map(fn ($i) => $first->copy()->addWeeks($i));
    }

    private function since(): Carbon
    {
        return now()->startOfWeek()->subWeeks($this->weeks - 1);
    }

    /** @return Collection<int, array{week: Carbon, students: ?int, average: ?float}> */
    public function moodByWeek(): Collection
    {
        $rows = MoodEntry::query()
            ->where('entry_date', '>=', $this->since()->toDateString())
            ->get(['user_id', 'mood', 'entry_date'])
            ->groupBy(fn ($e) => Carbon::parse($e->entry_date)->startOfWeek()->toDateString());

        return $this->weekStarts()->map(function (Carbon $week) use ($rows) {
            $entries = $rows->get($week->toDateString(), collect());
            $students = $entries->pluck('user_id')->unique()->count();
            $shown = $students >= $this->min;

            return [
                'week' => $week,
                'students' => $shown ? $students : null,
                'average' => $shown ? round($entries->avg('mood'), 1) : null,
                'term' => \App\Support\AcademicCalendar::labelForWeek($week),
            ];
        });
    }

    /** Posts per room over the period. @return Collection<int, array{room: string, posts: ?int}> */
    public function roomActivity(): Collection
    {
        $stats = Post::query()
            ->where('created_at', '>=', $this->since())
            ->select('room_id', DB::raw('count(*) as posts'), DB::raw('count(distinct user_id) as authors'))
            ->groupBy('room_id')
            ->get()
            ->keyBy('room_id');

        return Room::orderBy('name')->get(['id', 'name'])->map(function (Room $room) use ($stats) {
            $s = $stats->get($room->id);

            return [
                'room' => $room->name,
                'posts' => $s && $s->authors >= $this->min ? (int) $s->posts : null,
            ];
        });
    }

    /** Counselling requests by topic. @return Collection<int, array{topic: string, requests: ?int}> */
    public function counsellingTopics(): Collection
    {
        $stats = SupportRequest::query()
            ->where('created_at', '>=', $this->since())
            ->select('topic', DB::raw('count(*) as requests'), DB::raw('count(distinct student_id) as students'))
            ->groupBy('topic')
            ->get()
            ->keyBy('topic');

        return collect(config('safespace.support_request.topics'))->map(function ($label, $key) use ($stats) {
            $s = $stats->get($key);

            return [
                'topic' => $label,
                'requests' => $s && $s->students >= $this->min ? (int) $s->requests : null,
            ];
        })->values();
    }

    /** Safety alerts needing a counsellor, over the whole period. */
    public function safetyAlerts(): ?int
    {
        $s = SafetyEvent::query()
            ->where('created_at', '>=', $this->since())
            ->selectRaw('count(*) as alerts, count(distinct user_id) as students')
            ->first();

        return $s && $s->students >= $this->min ? (int) $s->alerts : null;
    }

    /** Interest in events in the period. @return Collection<int, array{title: string, when: Carbon, interested: ?int}> */
    public function eventInterest(): Collection
    {
        return WellnessEvent::query()
            ->where('starts_at', '>=', $this->since())
            ->withCount('interestedUsers')
            ->orderBy('starts_at')
            ->get()
            ->map(fn (WellnessEvent $e) => [
                'title' => $e->title,
                'when' => $e->starts_at,
                // Each interest is a different student (unique per event and student).
                'interested' => $e->interested_users_count >= $this->min ? $e->interested_users_count : null,
            ]);
    }
}

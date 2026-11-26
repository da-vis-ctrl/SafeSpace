<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\MoodEntry;
use App\Models\Post;
use App\Models\Room;
use App\Models\SafetyEvent;
use App\Models\SupportRequest;
use App\Models\User;
use App\Models\WellnessEvent;
use App\Models\WellnessResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Builds the SafeSpace wellbeing and usage report for a chosen period.
 *
 * PRIVACY: totals, averages and dates only. Never a name, alias, text, note, journal or message. Any figure that
 * comes from fewer than `insights.min_group_size` different students is returned as null ("too few to show"),
 * exactly as on the insights page, so a small number can't point back to a person.
 */
class ReportBuilder
{
    private int $min;

    public function __construct()
    {
        $this->min = max(2, (int) config('safespace.insights.min_group_size', 10));
    }

    public function minGroupSize(): int
    {
        return $this->min;
    }

    /** @return array<string, mixed> */
    public function build(Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        return [
            'from' => $from,
            'to' => $to,
            'min' => $this->min,
            'reach' => $this->reach($from, $to),
            'mood' => $this->mood($from, $to),
            'rooms' => $this->rooms($from, $to),
            'counselling' => $this->counselling($from, $to),
            'safety' => $this->safety($from, $to),
            'events' => $this->events($from, $to),
            'directory' => $this->directory(),
        ];
    }

    /** Apply the small-group rule to one figure. */
    private function shown(int $students, int|float $value): int|float|null
    {
        return $students >= $this->min ? $value : null;
    }

    private function reach(Carbon $from, Carbon $to): array
    {
        $members = ['student', 'peer_supporter'];

        return [
            'members' => User::whereIn('role', $members)->count(),
            'joined' => User::whereIn('role', $members)->whereBetween('created_at', [$from, $to])->count(),
            'peer_supporters' => User::where('role', 'peer_supporter')->count(),
        ];
    }

    private function mood(Carbon $from, Carbon $to): array
    {
        $entries = MoodEntry::query()
            ->whereDate('entry_date', '>=', $from->toDateString())
            ->whereDate('entry_date', '<=', $to->toDateString())
            ->get(['user_id', 'mood', 'entry_date']);

        $students = $entries->pluck('user_id')->unique()->count();
        $overall = $students >= $this->min;

        $weeks = collect();
        for ($week = $from->copy()->startOfWeek(); $week->lte($to); $week->addWeek()) {
            $inWeek = $entries->filter(fn ($e) => Carbon::parse($e->entry_date)->startOfWeek()->equalTo($week));
            $weekStudents = $inWeek->pluck('user_id')->unique()->count();
            $weeks->push([
                'week' => $week->copy(),
                'students' => $this->shown($weekStudents, $weekStudents),
                'average' => $this->shown($weekStudents, round((float) $inWeek->avg('mood'), 1)),
                'term' => \App\Support\AcademicCalendar::labelForWeek($week),
            ]);
        }

        return [
            'students' => $this->shown($students, $students),
            'checkins' => $overall ? $entries->count() : null,
            'average' => $overall ? round((float) $entries->avg('mood'), 1) : null,
            'spread' => $overall ? collect(range(1, 5))->mapWithKeys(fn ($m) => [$m => $entries->where('mood', $m)->count()])->all() : null,
            'weeks' => $weeks,
        ];
    }

    private function rooms(Carbon $from, Carbon $to): array
    {
        $stats = Post::query()
            ->whereBetween('created_at', [$from, $to])
            ->select('room_id', DB::raw('count(*) as posts'), DB::raw('count(distinct user_id) as authors'))
            ->groupBy('room_id')->get()->keyBy('room_id');

        $replies = Comment::query()->whereBetween('created_at', [$from, $to])
            ->selectRaw('count(*) as replies, count(distinct user_id) as authors')->first();

        $posts = Post::query()->whereBetween('created_at', [$from, $to])
            ->selectRaw('count(*) as posts, count(distinct user_id) as authors')->first();

        return [
            'posts' => $posts && $posts->authors >= $this->min ? (int) $posts->posts : null,
            'replies' => $replies && $replies->authors >= $this->min ? (int) $replies->replies : null,
            'by_room' => Room::orderBy('name')->get(['id', 'name'])->map(function (Room $room) use ($stats) {
                $s = $stats->get($room->id);

                return ['room' => $room->name, 'posts' => $s && $s->authors >= $this->min ? (int) $s->posts : null];
            }),
        ];
    }

    private function counselling(Carbon $from, Carbon $to): array
    {
        $base = fn () => SupportRequest::query()->whereBetween('created_at', [$from, $to]);

        $total = $base()->selectRaw('count(*) as requests, count(distinct student_id) as students')->first();

        $byTopic = $base()->select('topic', DB::raw('count(*) as requests'), DB::raw('count(distinct student_id) as students'))->groupBy('topic')->get()->keyBy('topic');
        $byStatus = $base()->select('status', DB::raw('count(*) as requests'), DB::raw('count(distinct student_id) as students'))->groupBy('status')->get()->keyBy('status');

        return [
            'requests' => $total && $total->students >= $this->min ? (int) $total->requests : null,
            'by_topic' => collect(config('safespace.support_request.topics'))->map(function ($label, $key) use ($byTopic) {
                $s = $byTopic->get($key);

                return ['topic' => $label, 'requests' => $s && $s->students >= $this->min ? (int) $s->requests : null];
            })->values(),
            'by_status' => collect(config('safespace.support_request.status_labels'))->map(function ($label, $key) use ($byStatus) {
                $s = $byStatus->get($key);

                return ['status' => $label, 'requests' => $s && $s->students >= $this->min ? (int) $s->requests : null];
            })->values(),
        ];
    }

    private function safety(Carbon $from, Carbon $to): array
    {
        $events = SafetyEvent::query()->whereBetween('created_at', [$from, $to])->get(['user_id', 'created_at', 'handled_at', 'status']);

        $students = $events->pluck('user_id')->unique()->count();
        $handled = $events->whereNotNull('handled_at');
        $handledStudents = $handled->pluck('user_id')->unique()->count();

        $hours = $handled->map(fn ($e) => $e->created_at->diffInMinutes($e->handled_at) / 60)->sort()->values();
        $median = $hours->isEmpty() ? null : round((float) ($hours->count() % 2
            ? $hours[intdiv($hours->count(), 2)]
            : ($hours[$hours->count() / 2 - 1] + $hours[$hours->count() / 2]) / 2), 1);

        return [
            'alerts' => $this->shown($students, $events->count()),
            'handled' => $this->shown($handledStudents, $handled->count()),
            'median_hours' => $handledStudents >= $this->min ? $median : null,
        ];
    }

    private function events(Carbon $from, Carbon $to): array
    {
        $held = WellnessEvent::query()
            ->where('is_published', true)->where('approval', 'approved')
            ->whereBetween('starts_at', [$from, $to])
            ->withCount('interestedUsers')->orderBy('starts_at')->get();

        return [
            'held' => $held->count(),
            'by_students' => $held->where('is_community', true)->count(),
            'waiting' => WellnessEvent::where('approval', 'pending')->count(),
            'list' => $held->map(fn (WellnessEvent $e) => [
                'title' => $e->title,
                'when' => $e->starts_at,
                'category' => $e->categoryLabel(),
                'interested' => $e->interested_users_count >= $this->min ? $e->interested_users_count : null,
            ]),
        ];
    }

    private function directory(): array
    {
        $listed = WellnessResource::where('is_active', true)->where('is_verified', true);

        return [
            'entries' => (clone $listed)->count(),
            'helplines' => (clone $listed)->where('service_type', 'helpline')->count(),
            'places' => (clone $listed)->whereIn('service_type', ['hospital', 'clinic', 'therapy', 'counselling'])->count(),
        ];
    }

    /**
     * The same numbers as flat rows for a spreadsheet: [section, measure, value].
     *
     * @return Collection<int, array{0: string, 1: string, 2: string|int|float}>
     */
    public function rows(array $r): Collection
    {
        $v = fn ($x) => $x === null ? "Fewer than {$r['min']} students" : $x;
        $rows = collect();

        $rows->push(['Reach', 'Students and peer supporters with an account', $r['reach']['members']]);
        $rows->push(['Reach', 'New accounts in the period', $r['reach']['joined']]);
        $rows->push(['Reach', 'Peer supporters', $r['reach']['peer_supporters']]);

        $rows->push(['Mood check-ins', 'Students who checked in', $v($r['mood']['students'])]);
        $rows->push(['Mood check-ins', 'Check-ins', $v($r['mood']['checkins'])]);
        $rows->push(['Mood check-ins', 'Average mood (1 to 5)', $v($r['mood']['average'])]);
        foreach ($r['mood']['spread'] ?? [] as $score => $count) {
            $rows->push(['Mood check-ins', "Check-ins scoring $score", $count]);
        }
        foreach ($r['mood']['weeks'] as $w) {
            $rows->push(['Mood by week', 'Week of ' . $w['week']->format('j M Y') . ($w['term'] ? ' [' . $w['term'] . ']' : '') . ' (average mood)', $v($w['average'])]);
        }

        $rows->push(['Rooms', 'Posts', $v($r['rooms']['posts'])]);
        $rows->push(['Rooms', 'Replies', $v($r['rooms']['replies'])]);
        foreach ($r['rooms']['by_room'] as $room) {
            $rows->push(['Rooms', 'Posts in ' . $room['room'], $v($room['posts'])]);
        }

        $rows->push(['Counselling requests', 'Requests', $v($r['counselling']['requests'])]);
        foreach ($r['counselling']['by_topic'] as $t) {
            $rows->push(['Counselling requests', 'Topic: ' . $t['topic'], $v($t['requests'])]);
        }
        foreach ($r['counselling']['by_status'] as $s) {
            $rows->push(['Counselling requests', 'Status: ' . $s['status'], $v($s['requests'])]);
        }

        $rows->push(['Safety alerts', 'Alerts raised', $v($r['safety']['alerts'])]);
        $rows->push(['Safety alerts', 'Alerts a counsellor has handled', $v($r['safety']['handled'])]);
        $rows->push(['Safety alerts', 'Median hours to be handled', $v($r['safety']['median_hours'])]);

        $rows->push(['Events', 'Events held', $r['events']['held']]);
        $rows->push(['Events', 'Posted by students', $r['events']['by_students']]);
        $rows->push(['Events', 'Waiting for a moderator now', $r['events']['waiting']]);
        foreach ($r['events']['list'] as $e) {
            $rows->push(['Events', $e['title'] . ' (' . $e['when']->format('j M Y') . ') interested', $v($e['interested'])]);
        }

        $rows->push(['Help directory', 'Confirmed entries listed', $r['directory']['entries']]);
        $rows->push(['Help directory', 'Helplines', $r['directory']['helplines']]);
        $rows->push(['Help directory', 'Hospitals, clinics and counselling places', $r['directory']['places']]);

        return $rows;
    }
}

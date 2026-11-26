<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SafetyEvent;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * How quickly safety alerts are handled. Accountability for the service, not a window into any student:
 * no aliases, no text, no links to the alert. Figures from fewer than the minimum number of students are hidden.
 */
class AlertResponseController extends Controller
{
    private const WEEKS = 8;

    public function __invoke(): View
    {
        $min = max(2, (int) config('safespace.insights.min_group_size', 10));

        $open = SafetyEvent::whereIn('status', ['open', 'acknowledged'])->orderBy('created_at')->get(['created_at', 'level']);
        $since = now()->subWeeks(self::WEEKS - 1)->startOfWeek();
        $events = SafetyEvent::where('created_at', '>=', $since)->get(['user_id', 'created_at', 'handled_at']);

        $weeks = collect();
        for ($week = $since->copy(); $week->lte(now()); $week->addWeek()) {
            $inWeek = $events->filter(fn ($e) => $e->created_at->between($week, $week->copy()->endOfWeek()));
            $handled = $inWeek->whereNotNull('handled_at');
            $students = $inWeek->pluck('user_id')->unique()->count();
            $handledStudents = $handled->pluck('user_id')->unique()->count();

            $weeks->push([
                'week' => $week->copy(),
                'raised' => $students >= $min ? $inWeek->count() : null,
                'handled' => $handledStudents >= $min ? $handled->count() : null,
                'median' => $handledStudents >= $min ? $this->median($handled->map(fn ($e) => $e->created_at->diffInMinutes($e->handled_at) / 60)) : null,
            ]);
        }

        $allHandled = $events->whereNotNull('handled_at');
        $handledStudents = $allHandled->pluck('user_id')->unique()->count();

        return view('admin.alerts', [
            'min' => $min,
            'openNow' => $open->count(),
            'oldestOpenHours' => $open->isEmpty() ? null : round($open->first()->created_at->diffInMinutes(now()) / 60, 1),
            'median' => $handledStudents >= $min ? $this->median($allHandled->map(fn ($e) => $e->created_at->diffInMinutes($e->handled_at) / 60)) : null,
            'weeks' => $weeks,
        ]);
    }

    private function median($hours): ?float
    {
        $sorted = $hours->sort()->values();
        if ($sorted->isEmpty()) {
            return null;
        }
        $n = $sorted->count();

        return round((float) ($n % 2 ? $sorted[intdiv($n, 2)] : ($sorted[$n / 2 - 1] + $sorted[$n / 2]) / 2), 1);
    }
}

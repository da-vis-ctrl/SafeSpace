<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\ReportBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generates the wellbeing and usage report for admins (print or save as PDF, or download as a spreadsheet).
 * PRIVACY: aggregates only, small groups hidden (see App\Services\ReportBuilder). Every report is logged.
 */
class ReportsController extends Controller
{
    private const MAX_DAYS = 366;

    public function index(): View
    {
        return view('admin.reports.index', [
            'presets' => [
                '30d' => ['Last 30 days', now()->subDays(29), now()],
                '90d' => ['Last 90 days', now()->subDays(89), now()],
                'this_month' => ['This month', now()->startOfMonth(), now()],
                'last_month' => ['Last month', now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            ],
            'min' => app(ReportBuilder::class)->minGroupSize(),
        ]);
    }

    public function show(Request $request, ReportBuilder $builder): View
    {
        [$from, $to] = $this->period($request);
        AuditLog::record($request->user(), 'REPORT_GENERATED', null, $from->toDateString() . ' to ' . $to->toDateString() . ' (page)');

        return view('admin.reports.report', ['r' => $builder->build($from, $to), 'by' => $request->user()]);
    }

    public function csv(Request $request, ReportBuilder $builder): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        AuditLog::record($request->user(), 'REPORT_GENERATED', null, $from->toDateString() . ' to ' . $to->toDateString() . ' (spreadsheet)');

        $report = $builder->build($from, $to);
        $rows = $builder->rows($report);
        $name = 'safespace-report-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv';

        return response()->streamDownload(function () use ($rows, $from, $to, $report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel reads the text as UTF-8
            fputcsv($out, ['SafeSpace wellbeing and usage report', $from->format('j M Y') . ' to ' . $to->format('j M Y')]);
            fputcsv($out, ['Generated', now()->format('j M Y, H:i')]);
            fputcsv($out, ['Privacy', "Totals only. Any figure from fewer than {$report['min']} students is hidden."]);
            fputcsv($out, []);
            fputcsv($out, ['Section', 'Measure', 'Value']);
            foreach ($rows as $row) {
                // A cell that starts with = + - or @ could run as a formula in a spreadsheet, so it is defused.
                fputcsv($out, array_map(fn ($c) => is_string($c) && preg_match('/^[=+\-@]/', $c) ? "'" . $c : $c, $row));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(Request $request): array
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:today'],
        ], [
            'to.before_or_equal' => 'The end date can\'t be in the future.',
            'to.after_or_equal' => 'The end date must be on or after the start date.',
        ]);

        $from = Carbon::parse($data['from'])->startOfDay();
        $to = Carbon::parse($data['to'])->endOfDay();

        if ($from->diffInDays($to) > self::MAX_DAYS) {
            throw ValidationException::withMessages(['to' => 'Choose a period of up to a year.']);
        }

        return [$from, $to];
    }
}

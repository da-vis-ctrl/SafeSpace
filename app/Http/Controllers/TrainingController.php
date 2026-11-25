<?php

namespace App\Http\Controllers;

use App\Models\TrainingCompletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The peer supporter academy: read a short module, answer three questions, and unlock applying to be a peer supporter.
 * Students and peer supporters only. Progress is private to the student.
 */
class TrainingController extends Controller
{
    public function index(Request $request): View
    {
        $progress = TrainingCompletion::where('user_id', $request->user()->id)->get()->keyBy('module');

        return view('academy.index', ['modules' => config('training.modules'), 'progress' => $progress, 'passPercent' => config('training.pass_percent'), 'finished' => TrainingCompletion::hasFinished($request->user())]);
    }

    public function show(Request $request, string $slug): View
    {
        $module = $this->module($slug);

        return view('academy.module', ['module' => $module, 'done' => TrainingCompletion::where('user_id', $request->user()->id)->where('module', $slug)->whereNotNull('passed_at')->exists(), 'result' => null]);
    }

    public function submit(Request $request, string $slug): View|RedirectResponse
    {
        $module = $this->module($slug);
        $count = count($module['quiz']);

        $rules = ['answers' => ['required', 'array', "size:$count"]];
        foreach (array_keys($module['quiz']) as $i) {
            $rules["answers.$i"] = ['required', 'integer', 'between:0,' . (count($module['quiz'][$i]['options']) - 1)];
        }
        $request->validate($rules, ['answers.*.required' => 'Answer every question.', 'answers.required' => 'Answer every question.', 'answers.size' => 'Answer every question.']);

        $answers = $request->input('answers');
        $right = collect($module['quiz'])->filter(fn ($q, $i) => (int) $answers[$i] === $q['correct'])->count();
        $percent = (int) round($right / $count * 100);
        $passed = $percent >= config('training.pass_percent');

        $completion = TrainingCompletion::where('user_id', $request->user()->id)->where('module', $slug)->first() ?? new TrainingCompletion();
        $completion->user_id = $request->user()->id;
        $completion->module = $slug;
        $completion->best_percent = max((int) $completion->best_percent, $percent);
        if ($passed && ! $completion->passed_at) {
            $completion->passed_at = now();
        }
        $completion->save();

        return view('academy.module', [
            'module' => $module,
            'done' => $completion->passed_at !== null,
            'result' => ['right' => $right, 'total' => $count, 'percent' => $percent, 'passed' => $passed, 'answers' => $answers],
        ]);
    }

    /** A printable certificate once every module is passed. Shows the alias only. */
    public function certificate(Request $request): View
    {
        abort_unless(TrainingCompletion::hasFinished($request->user()), 404);

        return view('academy.certificate', ['finishedOn' => TrainingCompletion::where('user_id', $request->user()->id)->max('passed_at')]);
    }

    private function module(string $slug): array
    {
        $module = collect(config('training.modules'))->firstWhere('slug', $slug);
        abort_unless($module, 404);

        return $module;
    }
}

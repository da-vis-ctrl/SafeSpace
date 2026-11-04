<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CounsellorQuestion;
use App\Services\SafetyScreener;
use App\Support\ContactInfoFilter;
use App\Support\StudentArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Ask a counsellor": a student asks anonymously; a counsellor answers publicly.
 * PRIVACY: who asked is never shown. The original wording is seen only by the student
 * and counsellors; everyone else sees the published version the counsellor approved.
 */
class QuestionController extends Controller
{
    public function index(Request $request): View
    {
        $topics = config('safespace.supporter_topics');
        $topic = array_key_exists((string) $request->query('topic'), $topics) ? $request->query('topic') : null;

        $answered = CounsellorQuestion::published()
            ->when($topic, fn ($q) => $q->where('topic', $topic))
            ->latest('answered_at')
            ->paginate(12)
            ->withQueryString();

        $mine = StudentArea::allows($request->user())
            ? CounsellorQuestion::where('user_id', $request->user()->id)->latest()->get()
            : collect();

        return view('questions.index', compact('answered', 'mine', 'topics', 'topic'));
    }

    public function create(Request $request): View
    {
        abort_unless(StudentArea::allows($request->user()), 403);

        return view('questions.create', ['topics' => config('safespace.supporter_topics')]);
    }

    public function store(Request $request, SafetyScreener $screener): RedirectResponse
    {
        $me = $request->user();
        abort_unless(StudentArea::allows($me), 403);

        $min = config('safespace.questions.min_length', 15);
        $max = config('safespace.questions.max_length', 1500);

        $data = $request->validate([
            'topic' => ['nullable', Rule::in(array_keys(config('safespace.supporter_topics')))],
            'body' => ['required', 'string', "min:$min", "max:$max"],
        ], [
            'body.required' => 'Write your question before sending.',
            'body.min' => "Add a little more detail (at least $min characters) so a counsellor can give a useful answer.",
            'body.max' => 'Questions can be up to ' . number_format($max) . ' characters.',
        ]);

        if ($found = ContactInfoFilter::find($data['body'])) {
            return back()->withInput()->withErrors([
                'body' => "Your question includes $found. Answers are shared with other students, so please take it out. "
                    . 'If you would like a counsellor to contact you, ask for counselling instead.',
            ]);
        }

        $pending = CounsellorQuestion::where('user_id', $me->id)->where('status', 'pending')->count();
        if ($pending >= config('safespace.questions.max_pending_per_student', 3)) {
            return back()->withInput()->withErrors([
                'body' => 'You already have ' . $pending . ' questions waiting for an answer. You can ask another once one has been answered.',
            ]);
        }

        $question = new CounsellorQuestion($data);
        $question->asker()->associate($me);

        $check = $screener->assess($question->body);
        $question->risk_level = $check['level']->value;
        $question->save();

        $flagged = $screener->flag($me, $question, $check['level'], $check['score']);

        return redirect()->route('questions.show', $question)
            ->with('status', $flagged ? null : 'Your question has been sent. You will see the answer here.')
            ->with('safety_flagged', (bool) $flagged);
    }

    public function show(Request $request, CounsellorQuestion $question): View
    {
        $isMine = (int) $question->user_id === $request->user()->id;
        abort_unless($question->isPublished() || $isMine, 404);

        return view('questions.show', ['question' => $question, 'isMine' => $isMine]);
    }

    /** The student can withdraw their question at any time, answered or not. */
    public function destroy(Request $request, CounsellorQuestion $question): RedirectResponse
    {
        abort_unless((int) $question->user_id === $request->user()->id, 404);

        AuditLog::record($request->user(), 'QUESTION_WITHDRAWN', $question);
        $question->delete();

        return redirect()->route('questions.index')->with('status', 'Your question has been removed.');
    }
}

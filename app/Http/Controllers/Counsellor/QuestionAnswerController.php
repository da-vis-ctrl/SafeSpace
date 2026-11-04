<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CounsellorQuestion;
use App\Support\ContactInfoFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Counsellors answer "Ask a counsellor" questions. They never see who asked. */
class QuestionAnswerController extends Controller
{
    public function index(): View
    {
        $pending = CounsellorQuestion::where('status', 'pending')
            ->orderByRaw("case risk_level when 'CRISIS' then 0 when 'HIGH' then 1 else 2 end")
            ->oldest()
            ->get();

        $recent = CounsellorQuestion::published()->latest('answered_at')->limit(10)->get();

        return view('counsellor.questions.index', compact('pending', 'recent'));
    }

    public function edit(CounsellorQuestion $question): View
    {
        return view('counsellor.questions.edit', ['question' => $question]);
    }

    public function update(Request $request, CounsellorQuestion $question): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['answer', 'decline'])],
            'public_question' => ['required_if:decision,answer', 'nullable', 'string', 'max:1500'],
            'answer' => ['required_if:decision,answer', 'nullable', 'string', 'max:5000'],
            'note_to_student' => ['required_if:decision,decline', 'nullable', 'string', 'max:1000'],
        ], [
            'public_question.required_if' => 'Write the question as it should appear to other students.',
            'answer.required_if' => 'Write an answer before publishing.',
            'note_to_student.required_if' => 'Let the student know why it won\'t be published, and where they can get help instead.',
        ]);

        if ($data['decision'] === 'answer') {
            foreach (['public_question' => 'question', 'answer' => 'answer'] as $field => $name) {
                if ($found = ContactInfoFilter::find($data[$field])) {
                    // Counsellors may legitimately link to a service, so only block personal details in the question.
                    if ($field === 'public_question') {
                        return back()->withInput()->withErrors([$field => "The published $name still includes $found. Please remove it before publishing."]);
                    }
                }
            }

            $question->forceFill([
                'status' => 'answered',
                'public_question' => $data['public_question'],
                'answer' => $data['answer'],
                'note_to_student' => $data['note_to_student'] ?? null,
                'answered_by' => $request->user()->id,
                'answered_at' => $question->answered_at ?? now(),
            ])->save();

            AuditLog::record($request->user(), 'QUESTION_ANSWERED', $question);
            $status = 'The answer has been published.';
        } else {
            $question->forceFill([
                'status' => 'declined',
                'public_question' => null,
                'answer' => null,
                'note_to_student' => $data['note_to_student'],
                'answered_by' => $request->user()->id,
                'answered_at' => null,
            ])->save();

            AuditLog::record($request->user(), 'QUESTION_DECLINED', $question);
            $status = 'The question will not be published. The student will see your note.';
        }

        return redirect()->route('questions.answer.index')->with('status', $status);
    }
}

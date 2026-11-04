@extends('layouts.app')

@section('title', 'Answer a question')

@push('styles')
<style>
    .original { padding: 16px 18px; border-radius: 14px; background: var(--bg); white-space: pre-line; margin: 8px 0 0; }
    .decide { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-top: 8px; }
    .decide label { margin: 0; font-weight: 400; cursor: pointer; position: relative; }
    .decide input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .decide span { display: block; padding: 12px 14px; border: 1px solid var(--line); border-radius: 12px; background: var(--surface); }
    .decide input:checked + span { border: 2px solid var(--green); background: var(--green-soft); padding: 11px 13px; font-weight: 700; }
    .decide input:focus-visible + span { outline: 3px solid #f2b84b; outline-offset: 2px; }
    fieldset.plain { border: 0; padding: 0; margin: 22px 0 0; min-width: 0; }
    fieldset.plain legend { font-weight: 700; padding: 0; }
    @media (max-width: 480px) { .decide { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('questions.answer.index') }}">&larr; All questions</a>

<div class="card">
    <div class="spread">
        <h1 style="margin:0">Answer a question</h1>
        @if (in_array($question->risk_level, ['HIGH', 'CRISIS'], true))
            <span class="badge badge-danger">Safety check: {{ strtolower($question->risk_level) }}</span>
        @endif
    </div>
    <p class="muted">Asked {{ $question->created_at->diffForHumans() }}@if ($question->topicLabel()) · {{ $question->topicLabel() }}@endif. You can't see who asked.</p>

    <h2 style="font-size:1rem;margin-top:18px">What the student wrote (private)</h2>
    <div class="original">{{ $question->body }}</div>

    @if (in_array($question->risk_level, ['HIGH', 'CRISIS'], true))
        <p class="hint" style="margin-top:12px">The safety check flagged this question, so it is also on your safety alerts. A public answer may not be the right response: you can decline it and use the note to point the student to counselling or urgent help.</p>
    @endif

    <form method="POST" action="{{ route('questions.answer.update', $question) }}" novalidate>
        @csrf @method('PUT')
        @php $decision = old('decision', $question->status === 'declined' ? 'decline' : 'answer'); @endphp

        <fieldset class="plain">
            <legend>What would you like to do?</legend>
            <div class="decide">
                <label><input type="radio" name="decision" value="answer" @checked($decision === 'answer')><span>Answer it publicly</span></label>
                <label><input type="radio" name="decision" value="decline" @checked($decision === 'decline')><span>Don't publish it</span></label>
            </div>
        </fieldset>

        <label for="public_question">Question as other students will see it</label>
        <textarea id="public_question" name="public_question" rows="4" maxlength="1500"
                  aria-describedby="pq-hint @error('public_question') pq-error @enderror"
                  @error('public_question') aria-invalid="true" @enderror>{{ old('public_question', $question->public_question ?? $question->body) }}</textarea>
        <p class="hint" id="pq-hint">Take out names, places, courses or details that could identify the student or anyone else.</p>
        @error('public_question') <p class="error" id="pq-error">{{ $message }}</p> @enderror

        <label for="answer">Your answer</label>
        <textarea id="answer" name="answer" rows="8" maxlength="5000"
                  @error('answer') aria-invalid="true" aria-describedby="answer-error" @enderror>{{ old('answer', $question->answer) }}</textarea>
        @error('answer') <p class="error" id="answer-error">{{ $message }}</p> @enderror

        <label for="note_to_student">A private note for the student <span class="muted" style="font-weight:400">(needed if you don't publish it)</span></label>
        <textarea id="note_to_student" name="note_to_student" rows="3" maxlength="1000"
                  aria-describedby="note-hint @error('note_to_student') note-error @enderror"
                  @error('note_to_student') aria-invalid="true" @enderror>{{ old('note_to_student', $question->note_to_student) }}</textarea>
        <p class="hint" id="note-hint">Only the student who asked sees this.</p>
        @error('note_to_student') <p class="error" id="note-error">{{ $message }}</p> @enderror

        <button type="submit" class="btn">Save</button>
    </form>
</div>
@endsection

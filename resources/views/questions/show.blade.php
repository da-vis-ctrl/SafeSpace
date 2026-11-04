@extends('layouts.app')

@section('title', 'Ask a counsellor')

@push('styles')
<style>
    .qa-full .question { font-size: 1.35rem; line-height: 1.35; margin: 8px 0 18px; }
    .qa-full .answer { border-left: 3px solid var(--green); padding: 2px 0 2px 18px; white-space: pre-line; }
    .qa-full .by { margin-top: 16px; color: var(--muted); font-size: .92rem; }
    .private { margin-top: 18px; padding: 16px 18px; border-radius: 14px; background: var(--bg); }
    .private h2 { font-size: 1rem; margin: 0 0 6px; }
    .private p { margin: 0 0 8px; white-space: pre-line; }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('questions.index') }}">&larr; Ask a counsellor</a>

@if (session('safety_flagged') && $isMine)
    @include('partials.safety-held', ['delivered' => false])
    <div style="height:16px"></div>
@endif

<div class="card qa-full">
    @if ($question->topicLabel()) <span class="badge">{{ $question->topicLabel() }}</span> @endif

    @if ($question->isPublished())
        <h1 class="question">{{ $question->public_question }}</h1>
        <div class="answer">{{ $question->answer }}</div>
        <p class="by">Answered by a university counsellor, {{ $question->answered_at->format('j F Y') }}.
            This is general information, not advice about your own situation.</p>
    @else
        <h1 class="question">Your question</h1>
        <p style="white-space:pre-line">{{ $question->body }}</p>
        @if ($question->status === 'pending')
            <p class="badge">Waiting for an answer</p>
            <p class="muted">A counsellor will answer as soon as they can. Only you can see this page until then.</p>
        @else
            <div class="private">
                <h2>This question won't be published</h2>
                <p>{{ $question->note_to_student }}</p>
                <a href="{{ route('counselling.create') }}">Ask for a counsellor</a>
            </div>
        @endif
    @endif

    @if ($isMine)
        <div class="private">
            <h2>Only you can see this</h2>
            @if ($question->isPublished())
                <p class="muted">Other students can read the question and answer above, but not who asked.</p>
                @if ($question->note_to_student)<p><strong>A note for you:</strong> {{ $question->note_to_student }}</p>@endif
            @endif
            <form method="POST" action="{{ route('questions.destroy', $question) }}">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-ghost" style="margin-top:4px">{{ $question->isPublished() ? 'Remove my question from the board' : 'Withdraw my question' }}</button>
            </form>
        </div>
    @endif
</div>
@endsection

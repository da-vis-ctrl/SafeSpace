@extends('layouts.app')

@section('title', 'Ask a counsellor')

@push('styles')
<style>
    .ask-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px 24px; }
    .ask-head h1 { margin: 0; }
    .ask-head p { margin: 6px 0 0; color: var(--muted); max-width: 36rem; }
    .ask-head .btn { margin: 0; }
    .topic-chips { display: flex; flex-wrap: wrap; gap: 8px; margin: 22px 0 6px; padding: 0; list-style: none; }
    .topic-chips a { display: inline-block; padding: 6px 14px; border-radius: 999px; border: 1px solid var(--line); background: var(--surface); text-decoration: none; color: var(--ink); font-size: .95rem; }
    .topic-chips a[aria-current] { background: var(--green); border-color: var(--green); color: var(--on-primary); font-weight: 700; }
    .mine { margin-top: 22px; }
    .mine h2, .qa-title { font-size: 1.05rem; margin: 0 0 10px; }
    .mine ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
    .mine li { min-width: 0; }
    .mine a { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px; background: var(--surface); border: 1px solid var(--line); text-decoration: none; color: var(--ink); }
    .mine a:hover { border-color: var(--green); }
    .mine .badge { flex: none; white-space: nowrap; }
    .mine .q { min-width: 0; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .qa { list-style: none; margin: 0; padding: 0; display: grid; gap: 14px; }
    .qa article { background: var(--surface); border: 1px solid var(--line); border-radius: 18px; padding: 20px 22px; }
    .qa .question { font-size: 1.12rem; font-weight: 700; line-height: 1.4; margin: 6px 0 12px; }
    .qa .question a { color: var(--ink); text-decoration: none; }
    .qa .question a:hover { text-decoration: underline; }
    .qa .answer { border-left: 3px solid var(--green); padding-left: 14px; color: var(--ink); }
    .qa .answer p { margin: 0; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .qa .meta { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px 14px; margin-top: 12px; font-size: .9rem; color: var(--muted); }
    .empty { text-align: center; padding: 34px 20px; background: var(--surface); border: 1px dashed var(--line); border-radius: 18px; }
    .empty p { margin: 0 0 6px; }
</style>
@endpush

@section('content')
<div class="ask-head">
    <div>
        <h1>Ask a counsellor</h1>
        <p>Ask a university counsellor anything about student wellbeing. Your question is answered here for everyone to read, and nobody sees who asked.</p>
    </div>
    @if (\App\Support\StudentArea::allows(auth()->user()))
        <a class="btn" href="{{ route('questions.create') }}">Ask a question</a>
    @endif
</div>

@if ($mine->isNotEmpty())
    <section class="mine" aria-labelledby="mine-title">
        <h2 id="mine-title">Your questions</h2>
        <ul>
            @foreach ($mine as $q)
                <li>
                    <a href="{{ route('questions.show', $q) }}">
                        <span class="q">{{ \Illuminate\Support\Str::limit($q->body, 90) }}</span>
                        <span class="badge {{ $q->status === 'answered' ? 'badge-accent' : '' }}">
                            {{ ['pending' => 'Waiting for an answer', 'answered' => 'Answered', 'declined' => 'Not published'][$q->status] ?? $q->status }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

<ul class="topic-chips" aria-label="Filter by topic">
    <li><a href="{{ route('questions.index') }}" @unless ($topic) aria-current="true" @endunless>All topics</a></li>
    @foreach ($topics as $key => $label)
        <li><a href="{{ route('questions.index', ['topic' => $key]) }}" @if ($topic === $key) aria-current="true" @endif>{{ $label }}</a></li>
    @endforeach
</ul>

<h2 class="qa-title" style="margin-top:18px">Answered questions</h2>
@if ($answered->isEmpty())
    <div class="empty">
        <p><strong>No answered questions {{ $topic ? 'on this topic ' : '' }}yet.</strong></p>
        <p class="muted">Questions appear here once a counsellor has answered them.</p>
    </div>
@else
    <ul class="qa">
        @foreach ($answered as $q)
            <li>
                <article aria-labelledby="q-{{ $q->public_id }}">
                    @if ($q->topicLabel()) <span class="badge">{{ $q->topicLabel() }}</span> @endif
                    <p class="question" id="q-{{ $q->public_id }}"><a href="{{ route('questions.show', $q) }}">{{ $q->public_question }}</a></p>
                    <div class="answer"><p>{{ $q->answer }}</p></div>
                    <div class="meta">
                        <span>Answered by a university counsellor, {{ $q->answered_at->diffForHumans() }}</span>
                        <a href="{{ route('questions.show', $q) }}">Read the full answer</a>
                    </div>
                </article>
            </li>
        @endforeach
    </ul>
    @if ($answered->hasPages())
        <nav class="spread" style="margin-top:18px" aria-label="More questions">
            @if ($answered->previousPageUrl()) <a href="{{ $answered->previousPageUrl() }}">&larr; Newer answers</a> @else <span></span> @endif
            <span class="muted">Page {{ $answered->currentPage() }} of {{ $answered->lastPage() }}</span>
            @if ($answered->nextPageUrl()) <a href="{{ $answered->nextPageUrl() }}">Older answers &rarr;</a> @else <span></span> @endif
        </nav>
    @endif
@endif
@endsection

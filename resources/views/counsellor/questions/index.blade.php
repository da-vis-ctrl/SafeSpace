@extends('layouts.app')

@section('title', 'Ask a counsellor questions')

@push('styles')
<style>
    .qlist { list-style: none; margin: 10px 0 0; padding: 0; display: grid; gap: 10px; }
    .qlist a { display: block; padding: 16px 18px; border-radius: 14px; border: 1px solid var(--line); background: var(--surface); color: var(--ink); text-decoration: none; }
    .qlist a:hover { border-color: var(--green); }
    .qlist .top { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 6px; font-size: .9rem; color: var(--muted); }
    .qlist .text { margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('counsellor.home') }}">&larr; Counsellor area</a>
<h1>Ask a counsellor</h1>
<p class="muted">Anonymous questions from students. You don't see who asked. Your answer is published for every student to read, so check the published wording leaves out anything that could identify anyone.</p>

<h2 style="margin-top:24px">Waiting for an answer ({{ $pending->count() }})</h2>
@if ($pending->isEmpty())
    <p class="muted">No questions are waiting. Thank you.</p>
@else
    <ul class="qlist">
        @foreach ($pending as $q)
            <li>
                <a href="{{ route('questions.answer.edit', $q) }}">
                    <span class="top">
                        @if (in_array($q->risk_level, ['HIGH', 'CRISIS'], true)) <span class="badge badge-danger">Safety check: {{ strtolower($q->risk_level) }}</span> @endif
                        @if ($q->topicLabel()) <span class="badge">{{ $q->topicLabel() }}</span> @endif
                        <span>Asked {{ $q->created_at->diffForHumans() }}</span>
                    </span>
                    <p class="text">{{ $q->body }}</p>
                </a>
            </li>
        @endforeach
    </ul>
@endif

@if ($recent->isNotEmpty())
    <h2 style="margin-top:30px">Recently answered</h2>
    <ul class="qlist">
        @foreach ($recent as $q)
            <li>
                <a href="{{ route('questions.answer.edit', $q) }}">
                    <span class="top"><span>Answered {{ $q->answered_at->diffForHumans() }}</span> <span>Edit</span></span>
                    <p class="text">{{ $q->public_question }}</p>
                </a>
            </li>
        @endforeach
    </ul>
@endif
@endsection

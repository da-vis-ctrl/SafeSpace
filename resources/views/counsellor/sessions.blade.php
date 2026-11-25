@extends('layouts.app')

@section('title', 'My sessions')

@section('content')
<a class="back" href="{{ route('counsellor.home') }}">&larr; Counsellor area</a>
<h1>My sessions</h1>
<p class="muted">Booked sessions, soonest first. Open one to message the student, see the call details, or close it after you've met.</p>

@if ($sessions->isEmpty())
    <div class="card"><p class="muted" style="margin:0">No sessions booked. Once students book you, they appear here.</p></div>
@else
    <ul class="threads">
        @foreach ($sessions as $session)
            <li>
                <a class="thread" href="{{ route('counselling.show', $session) }}">
                    <div class="spread">
                        <h3 style="margin:0">{{ $session->scheduled_for->format('l j M, g:i a') }}</h3>
                        <span class="badge {{ $session->priority === 'urgent' ? 'badge-danger' : '' }}">{{ $modeLabels[$session->preferred_mode] ?? $session->preferred_mode }}@if ($session->priority === 'urgent'), urgent @endif</span>
                    </div>
                    <div class="meta" style="margin-top:8px">
                        <span>{{ $session->student->alias }}</span>
                        <span>{{ config('safespace.support_request.topics.' . $session->topic, 'Counselling') }}</span>
                        <span>{{ $session->duration_minutes ?? 45 }} minutes</span>
                    </div>
                </a>
            </li>
        @endforeach
    </ul>
@endif
@endsection

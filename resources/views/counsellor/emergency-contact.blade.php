@extends('layouts.app')

@section('title', 'Emergency contact')

@section('content')
<a class="back" href="{{ route('counsellor.home') }}">&larr; Counsellor area</a>

<div class="card">
    <h1>Emergency contact for {{ $student->alias }}</h1>
    <p class="muted" style="margin-top:0">For the {{ strtolower($alert->level->value) }}-level safety alert from {{ $alert->created_at->diffForHumans() }}. This view has been recorded, and the student can see that you looked.</p>

    <dl style="display:grid; grid-template-columns:auto 1fr; gap:6px 16px; margin:16px 0 0">
        <dt class="muted">Number</dt>
        <dd style="margin:0"><strong>{{ $contact->phone }}</strong></dd>
        <dt class="muted">School</dt>
        <dd style="margin:0">{{ $contact->school }}</dd>
    </dl>
    @if ($contact->telHref())
        <p><a class="btn" href="{{ $contact->telHref() }}">Call {{ $contact->phone }}</a></p>
    @endif

    <div class="notice">
        <strong>This number is not verified.</strong> The student typed it themselves and nobody has checked it. It may be wrong. Treat the student's reply, not the number, as confirmation.
    </div>

    @if (! empty($steps))
        <h2 style="margin-top:22px">Prototype protocol</h2>
        <p class="hint" style="margin-top:0">Written for this demo and not agreed with a counselling office. A real service would set its own.</p>
        <ol>
            @foreach ($steps as $step)
                <li>{{ $step }}</li>
            @endforeach
        </ol>
    @endif
</div>
@endsection

@extends('layouts.app')

@section('title', 'Review events')

@push('styles')
<style>
    .review { padding: 18px 20px; display: grid; grid-template-columns: 160px 1fr; gap: 18px; }
    .review img { width: 160px; max-height: 220px; object-fit: cover; border-radius: 12px; border: 1px solid var(--line); }
    .review .no-poster { width: 160px; height: 110px; border-radius: 12px; border: 1px dashed var(--line); display: grid; place-items: center; color: var(--muted); font-size: .9rem; }
    .decide { display: flex; gap: 8px; flex-wrap: wrap; align-items: flex-end; margin-top: 12px; }
    .decide input[type=text] { flex: 1; min-width: 200px; margin: 0; }
    .decide .btn { margin: 0; }
    @media (max-width: 560px) { .review { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<h1>Review events</h1>
<p class="muted">Events students have posted. Check the poster as well as the words: look for phone numbers, QR codes, names of other people, anything unsafe or unkind. If you turn one down, say why so the student can fix it.</p>

@forelse ($events as $event)
    <div class="card review" style="margin-top:12px">
        <div>
            @if ($event->hasPoster())
                <a href="{{ route('events.poster', $event) }}" target="_blank" rel="noopener"><img src="{{ route('events.poster', $event) }}" alt="{{ $event->poster_alt }}"></a>
            @else
                <div class="no-poster">No poster</div>
            @endif
        </div>
        <div>
            <div class="spread">
                <strong>{{ $event->title }}</strong>
                <span class="badge badge-accent">{{ $event->categoryLabel() }}</span>
            </div>
            <div class="meta" style="margin-top:4px">
                <span>{{ $event->starts_at->format('D j M Y, g:i a') }}@if ($event->ends_at) to {{ $event->ends_at->format('g:i a') }}@endif</span>
                <span>{{ $event->location }}</span>
                @if ($event->campus)<span>{{ $event->campus->name }}</span>@endif
                <span>Posted by {{ $event->organiser?->alias ?? 'a deleted account' }}</span>
            </div>
            @if ($event->contact_phone)
                <p style="margin:10px 0 0"><span class="badge badge-warn">Check this number</span> {{ $event->contact_name }}: <strong>{{ $event->contact_phone }}</strong> <span class="muted">(the poster says it is a club, office or shared number, not a personal one)</span></p>
            @endif
            <div class="text" style="margin-top:10px">{{ $event->description }}</div>
            @if ($event->poster_alt)<p class="hint">Poster description: {{ $event->poster_alt }}</p>@endif

            <form method="POST" action="{{ route('events.review.decide', $event) }}" class="decide">
                @csrf
                <input type="hidden" name="_event" value="{{ $event->public_id }}">
                <label for="note-{{ $event->public_id }}" style="position:absolute; left:-9999px">Note for the student</label>
                <input id="note-{{ $event->public_id }}" name="note" type="text" maxlength="255" placeholder="Note for the student (needed if you turn it down)">
                <button type="submit" name="decision" value="approve" class="btn">Approve</button>
                <button type="submit" name="decision" value="reject" class="btn btn-danger">Turn down</button>
            </form>
            @if ($errors->has('note') && old('_event') === $event->public_id)<p class="error">{{ $errors->first('note') }}</p>@endif
        </div>
    </div>
@empty
    <div class="card" style="margin-top:12px"><p class="muted" style="margin:0">No events are waiting for review.</p></div>
@endforelse
@endsection

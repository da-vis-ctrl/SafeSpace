@extends('layouts.app')

@section('title', 'My events')

@section('content')
<a class="back" href="{{ route('events.index') }}">&larr; Wellness events</a>
<div class="spread">
    <h1 style="margin:0">Events I posted</h1>
    <a class="btn" style="margin:0" href="{{ route('events.submit') }}">Post an event</a>
</div>

@if ($events->isEmpty())
    <div class="card" style="margin-top:16px; text-align:center">@include('partials.empty-art')<p class="muted" style="margin:0">You haven't posted an event yet.</p></div>
@else
    <ul class="threads">
        @foreach ($events as $event)
            <li style="padding:14px 20px" class="spread">
                <span>
                    <strong>@if ($event->approval === 'approved')<a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>@else{{ $event->title }}@endif</strong>
                    <span class="meta">
                        <span>{{ $event->starts_at->format('D j M Y, g:i a') }}</span>
                        @if ($event->approval === 'pending')<span class="badge badge-plain">Waiting for a moderator</span>@endif
                        @if ($event->approval === 'approved')<span class="badge badge-accent">Visible to students</span><span>{{ $event->interested_users_count }} interested</span>@endif
                        @if ($event->approval === 'rejected')<span class="badge badge-warn">Not approved</span>@endif
                    </span>
                    @if ($event->approval === 'rejected' && $event->review_note)
                        <span class="muted" style="display:block; margin-top:4px">Moderator's note: {{ $event->review_note }}</span>
                    @endif
                </span>
                <form method="POST" action="{{ route('events.withdraw', $event) }}" class="inline-form">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-link danger">Remove</button>
                </form>
            </li>
        @endforeach
    </ul>
@endif
@endsection

@extends('layouts.app')

@section('title', 'Manage events')

@section('content')
<a class="back" href="{{ route('events.index') }}">&larr; Wellness events</a>
<div class="spread">
    <h1 style="margin:0">Manage events</h1>
    <a class="btn" style="margin:0" href="{{ route('events.create') }}">Add an event</a>
</div>

@if ($events->isEmpty())
    <div class="card" style="margin-top:16px"><p class="muted" style="margin:0">No events yet.</p></div>
@else
    <ul class="threads">
        @foreach ($events as $event)
            <li style="padding:14px 20px" class="spread">
                <span>
                    <strong>{{ $event->title }}</strong>
                    <span class="meta">
                        <span>{{ $event->starts_at->format('D j M Y, g:i a') }}</span>
                        <span>{{ $event->interested_users_count }} interested</span>
                        @unless ($event->is_published)<span class="badge badge-plain">Draft</span>@endunless
                        @if ($event->is_community)<span class="badge badge-plain">Student event</span>@endif
                        @if ($event->approval === 'pending')<span class="badge badge-warn">Waiting for review</span>@endif
                        @if ($event->approval === 'rejected')<span class="badge badge-warn">Not approved</span>@endif
                        @if ($event->starts_at->isPast())<span class="badge badge-plain">Past</span>@endif
                    </span>
                </span>
                <span class="row">
                    <a href="{{ route('events.edit', $event) }}">Edit</a>
                    <form method="POST" action="{{ route('events.destroy', $event) }}" class="inline-form">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-link danger">Delete</button>
                    </form>
                </span>
            </li>
        @endforeach
    </ul>
    @if ($events->hasPages())
        <nav class="pager" aria-label="Event pages">
            @if ($events->previousPageUrl()) <a href="{{ $events->previousPageUrl() }}">&larr; Newer</a> @else <span></span> @endif
            @if ($events->nextPageUrl()) <a href="{{ $events->nextPageUrl() }}">Older &rarr;</a> @else <span></span> @endif
        </nav>
    @endif
@endif
@endsection

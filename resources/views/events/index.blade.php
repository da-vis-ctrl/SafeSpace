@extends('layouts.app')

@section('title', 'Wellness events')

@push('styles')
<style>
    .day-group { margin-top: 26px; }
    .day-group h2 { font-size: 1.05rem; color: var(--muted); margin-bottom: 10px; }
    .event-row { display: grid; grid-template-columns: 64px 1fr auto; gap: 16px; align-items: center; padding: 16px 20px; }
    .event-date { text-align: center; border-radius: 14px; padding: 8px 0; background: var(--accent-soft); color: var(--accent); line-height: 1.1; }
    .event-date strong { display: block; font-size: 1.4rem; }
    .event-date span { font-size: .8rem; font-weight: 700; }
    .event-row h3 { margin: 0; }
    .event-row h3 a { color: var(--ink); text-decoration: none; }
    .event-row h3 a:hover { color: var(--green); }
    .event-main { display: flex; gap: 14px; align-items: flex-start; }
    .event-thumb { width: 72px; height: 72px; object-fit: cover; border-radius: 12px; border: 1px solid var(--line); flex: none; }
    .event-side { text-align: right; }
    .event-side form { margin: 6px 0 0; }
    .tabs-inline { display: inline-flex; border: 1px solid var(--line); border-radius: 999px; overflow: hidden; margin-top: 14px; }
    .tabs-inline a { padding: 6px 14px; text-decoration: none; color: var(--ink); font-size: .92rem; }
    .tabs-inline a[aria-current="true"] { background: var(--green); color: var(--on-primary); }
    @media (max-width: 560px) { .event-row { grid-template-columns: 56px 1fr; } .event-side { grid-column: 1 / -1; text-align: left; } }
</style>
@endpush

@section('content')
<div class="spread" style="align-items:flex-start">
    <div>
        <h1>Wellness events</h1>
        <p class="muted" style="margin:0">Workshops, support groups and activities from the counselling office and from other students. Saying you're interested is anonymous: only the number of interested students is shown.</p>
    </div>
    <div class="row" style="margin-top:4px">
        @if (\App\Support\StudentArea::allows(auth()->user()))
            <a class="btn" style="margin:0" href="{{ route('events.submit') }}">Post an event</a>
            <a class="btn btn-ghost" style="margin:0" href="{{ route('events.mine') }}">My events</a>
        @endif
        @if (auth()->user()->hasRole(\App\Enums\Role::Counsellor, \App\Enums\Role::Admin))
            <a class="btn btn-ghost" style="margin:0" href="{{ route('events.manage') }}">Manage events</a>
        @endif
        @if (auth()->user()->hasRole(\App\Enums\Role::Moderator, \App\Enums\Role::Admin))
            <a class="btn btn-ghost" style="margin:0" href="{{ route('events.review') }}">Review student events</a>
        @endif
    </div>
</div>

@if ($myCampus)
    <nav class="tabs-inline" aria-label="Which campus">
        <a href="{{ route('events.index', ['campus' => 'mine']) }}" @if ($campusFilter === 'mine') aria-current="true" @endif>{{ $myCampus->name }}</a>
        <a href="{{ route('events.index', ['campus' => 'all']) }}" @if ($campusFilter !== 'mine') aria-current="true" @endif>All campuses</a>
    </nav>
@endif

@forelse ($groups as $date => $events)
    @php $day = \Illuminate\Support\Carbon::parse($date); @endphp
    <section class="day-group">
        <h2>{{ $day->isToday() ? 'Today' : ($day->isTomorrow() ? 'Tomorrow' : $day->format('l j F')) }}</h2>
        <ul class="threads" style="margin-top:0">
            @foreach ($events as $event)
                <li class="event-row">
                    <span class="event-date" aria-hidden="true"><strong>{{ $event->starts_at->format('j') }}</strong><span>{{ $event->starts_at->format('M') }}</span></span>
                    <div class="event-main">
                        @if ($event->hasPoster())<img class="event-thumb" src="{{ route('events.poster', $event) }}" alt="{{ $event->poster_alt }}" loading="lazy">@endif
                        <div>
                        <h3><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h3>
                        <div class="meta" style="margin-top:4px">
                            <span class="badge badge-accent">{{ $event->categoryLabel() }}</span>
                            @if ($event->is_community)<span class="badge badge-plain">Posted by a student</span>@endif
                            <span>{{ $event->starts_at->format('g:i a') }}@if ($event->ends_at) to {{ $event->ends_at->format('g:i a') }}@endif</span>
                            <span>{{ $event->location }}</span>
                            @if ($event->campus)<span>{{ $event->campus->name }}</span>@endif
                        </div>
                        </div>
                    </div>
                    <div class="event-side">
                        <span class="muted">{{ $event->interested_users_count }} interested</span>
                        <form method="POST" action="{{ route('events.interest', $event) }}">
                            @csrf
                            @if (in_array($event->id, $interested, true))
                                <button type="submit" class="btn btn-sm" aria-pressed="true">Interested</button>
                            @else
                                <button type="submit" class="btn btn-ghost btn-sm" aria-pressed="false">I'm interested</button>
                            @endif
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@empty
    <div class="card" style="margin-top:20px">
        <h2>No events coming up</h2>
        <p class="muted" style="margin:0">New workshops and groups will appear here. In the meantime, the <a href="{{ route('rooms.index') }}">support rooms</a> are always open.</p>
    </div>
@endforelse
@endsection

@extends('layouts.app')

@section('title', 'Wellness events')

@push('styles')
<style>
    .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
    .chip { padding: 6px 14px; border: 1px solid var(--line); border-radius: 999px; text-decoration: none; color: var(--ink); font-size: .92rem; background: var(--surface); }
    .chip[aria-current="true"] { background: var(--green); border-color: var(--green); color: var(--on-primary); font-weight: 700; }
    .tabs-inline { display: inline-flex; border: 1px solid var(--line); border-radius: 999px; overflow: hidden; margin-top: 14px; }
    .tabs-inline a { padding: 6px 14px; text-decoration: none; color: var(--ink); font-size: .92rem; }
    .tabs-inline a[aria-current="true"] { background: var(--green); color: var(--on-primary); }

    .media { position: relative; background: var(--green-soft); aspect-ratio: 4 / 5; display: grid; place-items: center; overflow: hidden; }
    .media img { width: 100%; height: 100%; object-fit: contain; display: block; }
    .media .art { width: 100%; height: 100%; display: grid; place-items: center; text-align: center; color: #fff; padding: 16px;
        background: linear-gradient(145deg, hsl(var(--h) 52% 36%), hsl(calc(var(--h) + 28) 56% 24%)); }
    .media .art .big { font-size: 3.4rem; font-weight: 800; line-height: 1; }
    .media .art .mon { font-size: 1rem; letter-spacing: .12em; text-transform: uppercase; font-weight: 700; opacity: .9; }
    .media .art .cat { margin-top: 12px; font-size: .85rem; opacity: .85; }
    .pill { position: absolute; top: 10px; left: 10px; background: var(--surface); color: var(--ink); border-radius: 12px; padding: 4px 10px; text-align: center; line-height: 1.1; box-shadow: 0 2px 8px rgba(0,0,0,.18); }
    .pill strong { display: block; font-size: 1.15rem; } .pill span { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; }

    .hero { display: grid; grid-template-columns: minmax(200px, 300px) 1fr; overflow: hidden; margin-top: 20px; padding: 0; }
    .hero .body { padding: 22px; display: flex; flex-direction: column; gap: 8px; }
    .hero h2 { margin: 0; font-size: 1.5rem; }
    .hero h2 a, .ev h3 a { color: var(--ink); text-decoration: none; }
    .hero h2 a:hover, .ev h3 a:hover { color: var(--green); }
    .kicker { color: var(--accent); font-weight: 800; font-size: .82rem; letter-spacing: .08em; text-transform: uppercase; }

    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; margin-top: 16px; list-style: none; padding: 0; }
    .ev { padding: 0; overflow: hidden; display: flex; flex-direction: column; }
    .ev .body { padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
    .ev h3 { margin: 0; font-size: 1.05rem; }
    .ev .when { font-weight: 700; font-size: .92rem; }
    .actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: auto; padding-top: 8px; align-items: center; }
    .actions form { margin: 0; }
    @media (max-width: 640px) { .hero { grid-template-columns: 1fr; } .hero .media { aspect-ratio: 16 / 10; } }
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

<nav class="chips" aria-label="Type of event">
    <a class="chip" href="{{ route('events.index', array_filter(['campus' => $campusFilter])) }}" @if (! $category) aria-current="true" @endif>All</a>
    @foreach ($categories as $key => $label)
        <a class="chip" href="{{ route('events.index', array_filter(['campus' => $campusFilter, 'category' => $key])) }}" @if ($category === $key) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</nav>

@php
    $hues = ['workshop' => 165, 'group' => 205, 'activity' => 28, 'talk' => 268];
    $hue = fn ($e) => $hues[$e->category] ?? 330;

    $media = function ($event) use ($hue) {
        return $event;
    };
@endphp

@if ($events->isNotEmpty())
    @php $first = $events->first(); $rest = $events->slice(1); @endphp

    <article class="card hero" aria-labelledby="hero-title">
        <div class="media">
            @if ($first->hasPoster())
                <img src="{{ route('events.poster', $first) }}" alt="{{ $first->poster_alt }}">
            @else
                <div class="art" style="--h: {{ $hue($first) }}"><div><div class="big">{{ $first->starts_at->format('j') }}</div><div class="mon">{{ $first->starts_at->format('M') }}</div><div class="cat">{{ $first->categoryLabel() }}</div></div></div>
            @endif
        </div>
        <div class="body">
            <span class="kicker">Next up</span>
            <h2 id="hero-title"><a href="{{ route('events.show', $first) }}">{{ $first->title }}</a></h2>
            <div class="meta">
                <span class="badge badge-accent">{{ $first->categoryLabel() }}</span>
                @if ($first->is_community)<span class="badge badge-plain">Posted by a student</span>@endif
            </div>
            <p style="margin:0"><strong>{{ $first->starts_at->format('l j F, g:i a') }}@if ($first->ends_at) to {{ $first->ends_at->format('g:i a') }}@endif</strong><br>{{ $first->location }}@if ($first->campus), {{ $first->campus->name }}@endif</p>
            <p class="muted" style="margin:0">{{ \Illuminate\Support\Str::limit($first->description, 160) }}</p>
            <div class="actions">
                <a class="btn" style="margin:0" href="{{ route('events.show', $first) }}">Details</a>
                @if ($first->contactTel())<a class="btn btn-ghost" style="margin:0" href="{{ $first->contactTel() }}">Call {{ $first->contact_name ?: 'to ask' }}</a>@endif
                <form method="POST" action="{{ route('events.interest', $first) }}">
                    @csrf
                    @if (in_array($first->id, $interested, true))<button type="submit" class="btn btn-sm" aria-pressed="true">Interested</button>@else<button type="submit" class="btn btn-ghost btn-sm" aria-pressed="false">I'm interested</button>@endif
                </form>
                <span class="muted">{{ $first->interested_users_count }} interested</span>
            </div>
        </div>
    </article>

    @if ($rest->isNotEmpty())
        <ul class="grid" aria-label="More events">
            @foreach ($rest as $event)
                <li class="card ev">
                    <div class="media">
                        @if ($event->hasPoster())
                            <img src="{{ route('events.poster', $event) }}" alt="{{ $event->poster_alt }}" loading="lazy">
                        @else
                            <div class="art" style="--h: {{ $hue($event) }}"><div><div class="big">{{ $event->starts_at->format('j') }}</div><div class="mon">{{ $event->starts_at->format('M') }}</div><div class="cat">{{ $event->categoryLabel() }}</div></div></div>
                        @endif
                        <span class="pill" aria-hidden="true"><strong>{{ $event->starts_at->format('j') }}</strong><span>{{ $event->starts_at->format('M') }}</span></span>
                    </div>
                    <div class="body">
                        <div class="meta"><span class="badge badge-accent">{{ $event->categoryLabel() }}</span>@if ($event->is_community)<span class="badge badge-plain">Posted by a student</span>@endif</div>
                        <h3><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h3>
                        <div class="when">{{ $event->starts_at->format('D j M, g:i a') }}</div>
                        <div class="muted">{{ $event->location }}@if ($event->campus), {{ $event->campus->name }}@endif</div>
                        <div class="actions">
                            <form method="POST" action="{{ route('events.interest', $event) }}">
                                @csrf
                                @if (in_array($event->id, $interested, true))<button type="submit" class="btn btn-sm" aria-pressed="true">Interested</button>@else<button type="submit" class="btn btn-ghost btn-sm" aria-pressed="false">I'm interested</button>@endif
                            </form>
                            @if ($event->contactTel())<a class="btn btn-ghost btn-sm" href="{{ $event->contactTel() }}">Call</a>@endif
                            <span class="muted">{{ $event->interested_users_count }} interested</span>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@else
    <div class="card" style="margin-top:20px; text-align:center">
        @include('partials.empty-art')
        <h2>No events coming up</h2>
        <p class="muted" style="margin:0">@if ($category) Nothing in this category right now. <a href="{{ route('events.index', array_filter(['campus' => $campusFilter])) }}">See all events</a>. @else New workshops and groups will appear here. In the meantime, the <a href="{{ route('rooms.index') }}">support rooms</a> are always open.@endif</p>
    </div>
@endif
@endsection

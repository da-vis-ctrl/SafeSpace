@extends('layouts.app')

@section('title', $event->title)

@section('content')
<a class="back" href="{{ route('events.index') }}">&larr; Wellness events</a>

<article class="card">
    <span class="badge badge-accent">{{ $event->categoryLabel() }}</span>
    @if ($event->is_community)<span class="badge badge-plain">Posted by a student</span>@endif
    <h1 style="margin-top:10px">{{ $event->title }}</h1>

    @if ($event->hasPoster())
        <img src="{{ route('events.poster', $event) }}" alt="{{ $event->poster_alt }}" style="max-width:100%; max-height:520px; border-radius:14px; border:1px solid var(--line); margin-top:8px">
    @endif

    <dl style="display:grid; grid-template-columns:auto 1fr; gap:6px 16px; margin:16px 0 0">
        <dt class="muted">When</dt>
        <dd style="margin:0"><strong>{{ $event->starts_at->format('l j F Y, g:i a') }}</strong>@if ($event->ends_at) to {{ $event->ends_at->format('g:i a') }}@endif</dd>
        <dt class="muted">Where</dt>
        <dd style="margin:0">{{ $event->location }}@if ($event->campus), {{ $event->campus->name }}@endif</dd>
        @if ($event->is_community)
            <dt class="muted">Posted by</dt>
            <dd style="margin:0">{{ $event->organiser?->alias ?? 'A student' }}</dd>
        @endif
        @if ($event->contactTel())
            <dt class="muted">Questions?</dt>
            <dd style="margin:0"><a class="btn btn-ghost btn-sm" href="{{ $event->contactTel() }}">Call {{ $event->contact_name ?: $event->contact_phone }}</a> <span class="muted">{{ $event->contact_phone }}</span></dd>
        @endif
        <dt class="muted">Interested</dt>
        <dd style="margin:0">{{ $event->interested_users_count }} {{ \Illuminate\Support\Str::plural('student', $event->interested_users_count) }}</dd>
    </dl>

    <div class="text" style="margin-top:18px">{{ $event->description }}</div>

    <div class="row" style="margin-top:18px">
        <form method="POST" action="{{ route('events.interest', $event) }}" style="margin:0">
            @csrf
            <button type="submit" class="btn" style="margin:0" aria-pressed="{{ $isInterested ? 'true' : 'false' }}">{{ $isInterested ? "You're interested" : "I'm interested" }}</button>
        </form>
        <a class="btn btn-ghost" style="margin:0" href="{{ route('events.calendar', $event) }}">Add to my calendar</a>
    </div>
    <p class="hint">Nobody sees who is interested, only how many.</p>
    @if ($event->is_community)
        @include('posts.partials.report', ['type' => 'event', 'item' => $event])
    @endif
</article>
@endsection

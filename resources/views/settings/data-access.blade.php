@extends('layouts.app')

@section('title', __('Who has seen my data'))

@push('styles')
<style>
    .log { list-style: none; margin: 18px 0 0; padding: 0; border-left: 2px solid var(--line); }
    .log li { position: relative; padding: 0 0 18px 22px; }
    .log li::before { content: ""; position: absolute; left: -7px; top: 6px; width: 12px; height: 12px; border-radius: 50%; background: var(--surface); border: 2px solid var(--green); }
    .log time { display: block; font-size: .88rem; color: var(--muted); }
    .log p { margin: 2px 0 0; }
    .log .why { color: var(--muted); font-size: .95rem; }
    .what-counts { margin-top: 26px; padding: 16px 18px; border-radius: 14px; background: var(--green-soft); }
    .what-counts h2 { font-size: 1rem; margin: 0 0 6px; }
    .what-counts ul { margin: 0; padding-left: 20px; }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('settings.show') }}">&larr; {{ __('Settings') }}</a>
<h1>{{ __('Who has seen my data') }}</h1>
<p class="muted">Every time a staff member acts on your account or something you wrote, it is recorded and can't be changed or deleted. Here is that record. Staff are shown by role, not by name.</p>

@if ($records->isEmpty())
    <div class="card" style="margin-top:18px">
        <p style="margin:0"><strong>Nothing to show.</strong> No staff member has acted on your account or anything you wrote.</p>
    </div>
@else
    <ol class="log">
        @foreach ($records as $r)
            <li>
                <time datetime="{{ $r['when']->toIso8601String() }}">{{ $r['when']->format('j M Y, H:i') }}</time>
                <p><strong>{{ $r['who'] }}</strong> {{ $r['what'] }}.</p>
                @if ($r['why'])<p class="why">Reason given: {{ $r['why'] }}</p>@endif
            </li>
        @endforeach
    </ol>
@endif

<div class="what-counts">
    <h2>Good to know</h2>
    <ul>
        <li>No staff account can open your journal, mood notes, coping toolbox or safety plan in SafeSpace, so they never appear here. They are also stored encrypted.</li>
        <li>A counsellor who takes your counselling request reads the messages in it. That's listed once, when they take it on.</li>
        <li>Moderators can read support rooms like any student. They only see a private chat message if someone in that chat reported it.</li>
    </ul>
</div>
@endsection

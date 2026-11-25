@extends('layouts.app')

@section('title', __('Your space'))

@push('styles')
<style>
    .hero { position: relative; overflow: hidden; border-radius: 22px; background: var(--green-soft); min-height: 230px; padding: 28px 30px 24px; display: flex; flex-direction: column; justify-content: space-between; }
    .hero svg { position: absolute; bottom: 0; pointer-events: none; }
    .hero svg.horizon { left: 0; right: 0; width: 100%; height: 150px; }
    .hero svg.acacia { right: 18px; bottom: 6px; width: 220px; height: 150px; }
    @media (max-width: 560px) { .hero svg.acacia { width: 150px; height: 102px; right: 6px; opacity: .8; } }
    .hero-text { position: relative; max-width: 30ch; }
    .hero-text p { margin: 6px 0 0; color: var(--ink); }
    .hero h1 { font-size: 2.1rem; }
    .quick-mood { position: relative; align-self: flex-start; margin-top: 22px; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .quick-mood .label { font-weight: 700; margin-right: 4px; background: var(--surface); padding: 4px 10px; border-radius: 999px; }
    .quick-mood form { display: flex; gap: 6px; margin: 0; }
    .face-btn { width: 46px; height: 46px; border-radius: 50%; border: 0; background: var(--surface); font-size: 1.5rem; cursor: pointer; box-shadow: 0 1px 0 rgba(0,0,0,.06); }
    .face-btn:hover, .face-btn:focus-visible { transform: translateY(-2px); }
    @media (prefers-reduced-motion: reduce) { .face-btn:hover { transform: none; } }
    .checked-in { position: relative; align-self: flex-start; display: inline-flex; align-items: center; gap: 8px; margin-top: 22px; background: var(--surface); padding: 6px 14px 6px 8px; border-radius: 999px; font-weight: 700; }
    .checked-in span { font-size: 1.4rem; }

    .tiles { list-style: none; margin: 22px 0 0; padding: 0; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .tile { display: flex; flex-direction: column; gap: 6px; height: 100%; padding: 18px; border-radius: 16px; border: 1px solid var(--line); background: var(--surface); text-decoration: none; color: var(--ink); }
    .tile:hover { border-color: var(--green); color: var(--ink); }
    .tile .ic { width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; background: var(--green-soft); color: var(--green); }
    .tile .ic.accent { background: var(--accent-soft); color: var(--accent); }
    .tile .ic svg { width: 21px; height: 21px; }
    .tile strong { font-size: 1.05rem; }
    .tile span.s { color: var(--muted); font-size: .92rem; }
    .tile .pill { align-self: flex-start; margin-top: auto; }
    .section-title { margin: 30px 0 0; font-size: 1.1rem; }
    @media (max-width: 720px) { .tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 480px) {
        .hero { padding: 22px 20px; } .hero h1 { font-size: 1.6rem; }
        .tiles { gap: 10px; }
        .tile { padding: 14px; gap: 4px; }
        .tile strong { font-size: .98rem; }
        .tile span.s { font-size: .85rem; }
        .face-btn { width: 42px; height: 42px; font-size: 1.35rem; }
    }
    @media (max-width: 330px) { .tiles { grid-template-columns: 1fr; } }
</style>
@endpush

@php
    $icon = fn (string $d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
    $paths = [
        'rooms' => 'M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v9a1.5 1.5 0 0 1-1.5 1.5H9l-5 4z',
        'chats' => 'M8 10h8M8 14h5M5 4h14a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-6l-5 3v-3H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z',
        'mentors' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c.6-3.4 3.3-5.5 6.5-5.5s5.9 2.1 6.5 5.5M16 4.6a3.3 3.3 0 0 1 0 6.3M18 14.8c2 .7 3.2 2.5 3.5 5.2',
        'events' => 'M5 6h14v14H5zM5 10h14M9 3v5M15 3v5',
        'counselling' => 'M12 21s-7.5-4.6-9.6-9.2C.9 8.3 3 4.5 6.8 4.5c2.2 0 3.7 1.2 5.2 3 1.5-1.8 3-3 5.2-3 3.8 0 5.9 3.8 4.4 7.3C19.5 16.4 12 21 12 21z',
        'journal' => 'M6 3h11a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H6zM6 3a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2M9 8h6M9 12h6',
        'calm' => 'M3 8h10a3 3 0 1 0-3-3M3 12h15a3 3 0 1 1-3 3M3 16h7',
        'coping' => 'M4 8h16v11H4zM9 8V5h6v3M4 13h16',
        'plan' => 'M12 3l7 3v5c0 5-3.5 8.6-7 10-3.5-1.4-7-5-7-10V6z M9 12l2 2 4-4',
        'staff' => 'M4 20V9l8-5 8 5v11M9 20v-6h6v6',
    ];
@endphp

@section('content')
<section class="hero" aria-labelledby="greeting">
    {{-- The horizon: hills stretch with the card; the acacia and sun keep their shape. --}}
    <svg class="horizon" viewBox="0 0 760 150" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 100 C 120 66, 240 90, 340 78 S 560 50, 760 74 V150 H0Z" style="fill: var(--green); opacity: .16"/>
        <path d="M0 122 C 150 96, 290 118, 430 102 S 650 92, 760 108 V150 H0Z" style="fill: var(--green); opacity: .28"/>
        <path d="M0 140 C 200 128, 360 142, 520 132 S 700 128, 760 134 V150 H0Z" style="fill: var(--green); opacity: .45"/>
    </svg>
    <svg class="acacia" viewBox="0 0 220 150" aria-hidden="true">
        <circle cx="70" cy="52" r="24" style="fill: var(--surface); opacity: .9"/>
        <g style="fill: var(--green); opacity: .7">
            <path d="M138 128 C 137 108, 133 92, 126 80 L 131 78 C 137 88, 141 100, 143 112 C 147 98, 153 86, 162 76 L 166 79 C 156 92, 150 108, 148 128Z"/>
            <path d="M84 78 C 96 60, 196 56, 214 74 C 194 84, 104 88, 84 78Z"/>
            <path d="M112 66 C 124 52, 176 50, 188 62 C 174 69, 124 71, 112 66Z"/>
        </g>
    </svg>

    <div class="hero-text">
        <h1 id="greeting">{{ $greeting }}, {{ $me->alias }}</h1>
        <p>{{ __('This is your space. Take what you need today.') }}</p>
    </div>

    @if ($student)
        @if ($todayMood)
            <div class="checked-in">
                <span aria-hidden="true">{{ $levels[$todayMood]['emoji'] }}</span>
                {{ __('Today you said') }}: {{ __($levels[$todayMood]['label']) }}
                <a href="{{ route('mood.index') }}" style="font-weight:400">{{ __('Change') }}</a>
            </div>
        @else
            <div class="quick-mood">
                <span class="label" id="quick-mood-label">{{ __('How are you today?') }}</span>
                <form method="POST" action="{{ route('mood.store') }}" aria-labelledby="quick-mood-label">
                    @csrf
                    <input type="hidden" name="from" value="dashboard">
                    @foreach ($levels as $value => $level)
                        <button type="submit" name="mood" value="{{ $value }}" class="face-btn" title="{{ __($level['label']) }}" aria-label="{{ __($level['label']) }}">{{ $level['emoji'] }}</button>
                    @endforeach
                </form>
            </div>
        @endif
    @endif
</section>

@if (! empty($nextSession))
    <section class="card card-soft" style="margin-bottom:16px" aria-label="{{ __('Your next session') }}">
        <div class="spread">
            <div>
                <strong>{{ __('Your next counselling session') }}</strong>
                <div class="muted">{{ $nextSession->scheduled_for->format('l j M, g:i a') }}</div>
            </div>
            <a class="btn" style="margin:0" href="{{ route('counselling.show', $nextSession) }}">{{ $nextSession->canJoinNow() ? __('Join now') : __('Details') }}</a>
        </div>
    </section>
@endif

@isset($staff)
    <ul class="tiles">
        <li style="grid-column: 1 / -1">
            <a class="tile" href="{{ route($staff['route']) }}">
                <span class="ic">{!! $icon($paths['staff']) !!}</span>
                <strong>{{ $staff['title'] }}</strong>
                <span class="s">{{ implode(', ', $staff['lines']) }}</span>
            </a>
        </li>
    </ul>
@endisset

<h2 class="section-title">{{ __('Connect') }}</h2>
<ul class="tiles">
    <li>
        <a class="tile" href="{{ route('rooms.index') }}">
            <span class="ic">{!! $icon($paths['rooms']) !!}</span>
            <strong>{{ __('Support rooms') }}</strong>
            <span class="s">@if ($latestPost){{ __('Latest post') }} {{ $latestPost->created_at->diffForHumans() }}, {{ $latestPost->room->name }}@else{{ __('Talk with students who understand') }}@endif</span>
        </a>
    </li>
    @if ($student || $me->hasRole(\App\Enums\Role::Counsellor))
        <li>
            <a class="tile" href="{{ route('chats.index') }}">
                <span class="ic accent">{!! $icon($paths['chats']) !!}</span>
                <strong>{{ __('Chats') }}</strong>
                <span class="s">{{ __('One-to-one with a peer supporter or mentor') }}</span>
                @if (($unreadChats ?? 0) > 0)<span class="badge pill">{{ $unreadChats }} {{ __('new') }}</span>@endif
            </a>
        </li>
    @endif
    <li>
        <a class="tile" href="{{ route('supporters.index') }}">
            <span class="ic accent">{!! $icon($paths['mentors']) !!}</span>
            <strong>{{ __('Mentors') }}</strong>
            <span class="s">{{ $supportersReady }} {{ __('ready to talk, checked by the counselling office') }}</span>
        </a>
    </li>
    <li>
        <a class="tile" href="{{ route('events.index') }}">
            <span class="ic">{!! $icon($paths['events']) !!}</span>
            <strong>{{ __('Events') }}</strong>
            <span class="s">@if ($nextEvent){{ __('Next') }}: {{ $nextEvent->title }}, {{ $nextEvent->starts_at->format('D j M') }}@else{{ __('Workshops and support groups') }}@endif</span>
        </a>
    </li>
    @if ($student)
        <li>
            <a class="tile" href="{{ route('counselling.index') }}">
                <span class="ic">{!! $icon($paths['counselling']) !!}</span>
                <strong>{{ __('Counselling') }}</strong>
                <span class="s">@if ($openRequest){{ $openRequest->statusLabel() }}@else{{ __('Ask to talk to a counsellor, confidentially') }}@endif</span>
            </a>
        </li>
    @endif
    @if (Route::has('questions.index'))
        <li>
            <a class="tile" href="{{ route('questions.index') }}">
                <span class="ic accent">{!! $icon('M9.1 9a3 3 0 1 1 4.2 2.7c-.8.4-1.3 1.1-1.3 2v.3M12 17.5h.01M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20z') !!}</span>
                <strong>{{ __('Ask a counsellor') }}</strong>
                <span class="s">{{ __('Anonymous questions, answered for everyone') }}</span>
            </a>
        </li>
    @endif
    <li style="grid-column: 1 / -1">
        <a class="tile" href="{{ route('help') }}">
            <span class="ic" style="background: var(--danger-soft); color: var(--danger)">{!! $icon('M12 8v5M12 16h.01M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z') !!}</span>
            <strong>{{ __('Get help now') }}</strong>
            <span class="s">{{ __('If things feel like too much right now') }}</span>
        </a>
    </li>
</ul>

@if ($student)
    <h2 class="section-title">{{ __('Just for me') }}</h2>
    <ul class="tiles">
        <li>
            <a class="tile" href="{{ route('journal.index') }}">
                <span class="ic">{!! $icon($paths['journal']) !!}</span>
                <strong>{{ __('Journal') }}</strong>
                <span class="s">{{ trans_choice(':count entry|:count entries', $journalCount, ['count' => $journalCount]) }}, {{ __('only you can read them') }}</span>
            </a>
        </li>
        <li>
            <a class="tile" href="{{ route('mood.year') }}">
                <span class="ic">{!! $icon('M4 4h4v4H4zM10 4h4v4h-4zM16 4h4v4h-4zM4 10h4v4H4zM10 10h4v4h-4zM16 10h4v4h-4zM4 16h4v4H4zM10 16h4v4h-4z') !!}</span>
                <strong>{{ __('My year in colour') }}</strong>
                <span class="s">{{ __('See patterns in how you have felt') }}</span>
            </a>
        </li>
        <li>
            <a class="tile" href="{{ route('calm.index') }}">
                <span class="ic">{!! $icon($paths['calm']) !!}</span>
                <strong>{{ __('Calm tools') }}</strong>
                <span class="s">{{ __('Breathing and grounding, in two minutes') }}</span>
            </a>
        </li>
        <li>
            <a class="tile" href="{{ route('programmes.index') }}">
                <span class="ic">{!! $icon($paths['calm']) !!}</span>
                <strong>{{ __('Guided programmes') }}</strong>
                <span class="s">{{ __('Seven small steps, at your own pace') }}</span>
            </a>
        </li>
        <li>
            <a class="tile" href="{{ route('coping.index') }}">
                <span class="ic">{!! $icon($paths['coping']) !!}</span>
                <strong>{{ __('Coping toolbox') }}</strong>
                <span class="s">{{ $copingCount ? $copingCount . ' ' . __('ideas saved') : __('Save what helps you') }}</span>
            </a>
        </li>
        <li>
            <a class="tile" href="{{ route('safety-plan.show') }}">
                <span class="ic">{!! $icon($paths['plan']) !!}</span>
                <strong>{{ __('My safety plan') }}</strong>
                <span class="s">{{ $hasPlan ? __('Ready when you need it') : __('Plan for harder moments') }}</span>
            </a>
        </li>
        <li>
            <a class="tile" href="{{ route('mood.index') }}">
                <span class="ic">{!! $icon('M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8.5 14.5c.9 1 2.1 1.5 3.5 1.5s2.6-.5 3.5-1.5M9 9.5h.01M15 9.5h.01') !!}</span>
                <strong>{{ __('Mood check-in') }}</strong>
                <span class="s">{{ __('Your last 30 days') }}</span>
            </a>
        </li>
    </ul>
    @if (! ($hasEmergencyContact ?? true) && config('safespace.emergency_contact.enabled'))
        <p class="hint" style="margin-top:16px">Optional: if you want, you can <a href="{{ route('settings.emergency.edit') }}">leave an emergency contact</a> so a counsellor can try to reach you if you might be in danger. You can skip this and change your mind any time.</p>
    @endif
@endif
@endsection

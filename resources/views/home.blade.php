@extends('layouts.app')

@section('title', __('You are not alone'))

@push('styles')
<style>
    .welcome { position: relative; overflow: hidden; border-radius: 26px; background: var(--green-soft); padding: 44px 36px 132px; }
    .welcome svg { position: absolute; bottom: 0; pointer-events: none; }
    .welcome svg.horizon { left: 0; right: 0; width: 100%; height: 170px; }
    .welcome svg.acacia { right: 24px; bottom: 8px; width: 260px; height: 178px; }
    .welcome-text { position: relative; max-width: 26rem; }
    .welcome h1 { font-size: clamp(2.1rem, 6vw, 3.1rem); line-height: 1.08; letter-spacing: -0.01em; margin: 0 0 14px; }
    .welcome p.lead { font-size: 1.15rem; margin: 0 0 24px; color: var(--ink); }
    .welcome .actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
    .welcome .actions .btn { margin: 0; }
    .welcome .actions .quiet { font-weight: 700; padding: 10px 6px; }
    .welcome .small { margin: 14px 0 0; font-size: .95rem; color: var(--muted); }

    .promises { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 26px; margin: 40px 4px 0; }
    .promise h2 { font-size: 1.05rem; margin: 10px 0 4px; }
    .promise p { margin: 0; color: var(--muted); font-size: .97rem; }
    .promise .ic { width: 40px; height: 40px; border-radius: 12px; background: var(--green-soft); color: var(--green); display: grid; place-items: center; }
    .promise .ic svg { width: 22px; height: 22px; }

    .offer { margin-top: 44px; }
    .offer h2 { font-size: 1.35rem; margin: 0 0 6px; }
    .offer > p { margin: 0 0 18px; color: var(--muted); }
    .offer ul { list-style: none; margin: 0; padding: 0; border-top: 1px solid var(--line); }
    .offer li { display: grid; grid-template-columns: 11rem 1fr; gap: 16px; padding: 14px 4px; border-bottom: 1px solid var(--line); }
    .offer li strong { color: var(--green-dark); }
    .offer li span { color: var(--ink); }

    .now { margin-top: 40px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px 24px; padding: 22px 24px; border-radius: 18px; background: var(--surface); border: 1px solid var(--line); border-left: 6px solid var(--accent); }
    .now h2 { font-size: 1.1rem; margin: 0 0 2px; }
    .now p { margin: 0; color: var(--muted); }
    .now .links { display: flex; gap: 10px; flex-wrap: wrap; }
    .now .links .btn { margin: 0; width: auto; display: inline-flex; align-items: center; }

    @media (max-width: 720px) {
        .welcome { padding: 30px 22px 118px; }
        .welcome svg.acacia { width: 170px; height: 116px; right: 6px; opacity: .85; }
        .promises { grid-template-columns: 1fr; gap: 18px; }
        .promise { display: grid; grid-template-columns: 40px 1fr; column-gap: 14px; }
        .promise .ic { grid-row: span 2; }
        .promise h2 { margin-top: 0; }
        .offer li { grid-template-columns: 1fr; gap: 2px; }
    }
</style>
@endpush

@php
    $icon = fn (string $d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
@endphp

@section('content')
<section class="welcome" aria-labelledby="welcome-title">
    <svg class="horizon" viewBox="0 0 760 170" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 110 C 120 74, 240 100, 340 86 S 560 56, 760 82 V170 H0Z" style="fill: var(--green); opacity: .16"/>
        <path d="M0 136 C 150 106, 290 130, 430 114 S 650 102, 760 120 V170 H0Z" style="fill: var(--green); opacity: .28"/>
        <path d="M0 158 C 200 144, 360 160, 520 148 S 700 144, 760 150 V170 H0Z" style="fill: var(--green); opacity: .45"/>
    </svg>
    <svg class="acacia" viewBox="0 0 220 150" aria-hidden="true">
        <circle cx="70" cy="52" r="24" style="fill: var(--surface); opacity: .9"/>
        <g style="fill: var(--green); opacity: .7">
            <path d="M138 128 C 137 108, 133 92, 126 80 L 131 78 C 137 88, 141 100, 143 112 C 147 98, 153 86, 162 76 L 166 79 C 156 92, 150 108, 148 128Z"/>
            <path d="M84 78 C 96 60, 196 56, 214 74 C 194 84, 104 88, 84 78Z"/>
            <path d="M112 66 C 124 52, 176 50, 188 62 C 174 69, 124 71, 112 66Z"/>
        </g>
    </svg>

    <div class="welcome-text">
        <h1 id="welcome-title">{{ __('You are not alone') }}</h1>
        <p class="lead">{{ __('A calm place for university students to talk, reflect and find support, under an alias.') }}</p>

        <div class="actions">
            @auth
                <a class="btn" href="{{ route('dashboard') }}">{{ __('Go to your space') }}</a>
            @else
                <a class="btn" href="{{ route('register') }}">{{ __('Join with an alias') }}</a>
                <a class="quiet" href="{{ route('login') }}">{{ __('I already have an alias') }}</a>
            @endauth
        </div>
        @guest
            <p class="small">{{ __('No name, email or phone number needed.') }}</p>
        @endguest
    </div>
</section>

<div class="promises">
    <div class="promise">
        <span class="ic">{!! $icon('M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c.8-4 4-6 8-6s7.2 2 8 6') !!}</span>
        <h2>{{ __('Only your alias is shown') }}</h2>
        <p>{{ __('Other students see the alias you were given, never who you are.') }}</p>
    </div>
    <div class="promise">
        <span class="ic">{!! $icon('M6 10V8a6 6 0 1 1 12 0v2M5 10h14v11H5zM12 14v3') !!}</span>
        <h2>{{ __('Your journal stays yours') }}</h2>
        <p>{{ __('Journal entries and mood notes are private to you, and stored encrypted.') }}</p>
    </div>
    <div class="promise">
        <span class="ic">{!! $icon('M12 21s-7.5-4.6-9.6-9.2C.9 8.3 3 4.5 6.8 4.5c2.2 0 3.7 1.2 5.2 3 1.5-1.8 3-3 5.2-3 3.8 0 5.9 3.8 4.4 7.3C19.5 16.4 12 21 12 21z') !!}</span>
        <h2>{{ __('Real people, when you want them') }}</h2>
        <p>{{ __('Trained peer supporters, mentors and university counsellors.') }}</p>
    </div>
</div>

<section class="offer" aria-labelledby="offer-title">
    <h2 id="offer-title">{{ __('What you can do here') }}</h2>
    <p>{{ __('Use as much or as little as you like.') }}</p>
    <ul>
        <li><strong>{{ __('Support rooms') }}</strong><span>{{ __('Share what is on your mind and reply to others going through the same thing.') }}</span></li>
        <li><strong>{{ __('Mentors') }}</strong><span>{{ __('Chat one-to-one with a peer supporter or mentor checked by the counselling office.') }}</span></li>
        <li><strong>{{ __('Counselling') }}</strong><span>{{ __('Ask to talk to a counsellor, confidentially') }}.</span></li>
        <li><strong>{{ __('Events') }}</strong><span>{{ __('Workshops and support groups') }}.</span></li>
        <li><strong>{{ __('Calm tools') }}</strong><span>{{ __('Breathing and grounding, in two minutes') }}. <a href="{{ route('calm.index') }}">{{ __('Try them now, no account needed') }}</a></span></li>
    </ul>
</section>

<section class="now" aria-labelledby="now-title">
    <div>
        <h2 id="now-title">{{ __('Need help right now?') }}</h2>
        <p>{{ __('See who you can contact and where to find them.') }}</p>
    </div>
    <div class="links">
        <a class="btn" href="{{ route('help') }}">{{ __('Get help now') }}</a>
        @if (Route::has('help.directory'))
            <a class="btn btn-outline" href="{{ route('help.directory') }}">{{ __('Places near me') }}</a>
        @endif
    </div>
</section>
@endsection

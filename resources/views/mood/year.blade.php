@extends('layouts.app')

@section('title', 'Your year in colour')

@push('styles')
<style>
    :root { --m1: #5d6f99; --m2: #97aacd; --m3: #e3d6a8; --m4: #8fcfae; --m5: #2f9a6e; }
    .year { display: grid; gap: 6px; margin-top: 18px; }
    .month { display: grid; grid-template-columns: 44px 1fr; gap: 8px; align-items: center; }
    .month-name { font-size: .85rem; color: var(--muted); font-weight: 700; }
    .days { display: grid; grid-template-columns: repeat(31, minmax(0, 1fr)); gap: 3px; }
    .px { aspect-ratio: 1; border-radius: 3px; background: var(--bg); border: 1px solid var(--line); }
    .px.none { visibility: hidden; }
    .px.today { outline: 2px solid var(--ink); outline-offset: 1px; }
    .px[data-m="1"] { background: var(--m1); border-color: var(--m1); }
    .px[data-m="2"] { background: var(--m2); border-color: var(--m2); }
    .px[data-m="3"] { background: var(--m3); border-color: var(--m3); }
    .px[data-m="4"] { background: var(--m4); border-color: var(--m4); }
    .px[data-m="5"] { background: var(--m5); border-color: var(--m5); }
    .legend { display: flex; flex-wrap: wrap; gap: 6px 14px; margin-top: 16px; font-size: .9rem; }
    .legend span { display: inline-flex; align-items: center; gap: 6px; }
    .legend i { width: 14px; height: 14px; border-radius: 3px; display: inline-block; }
    .tally { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; margin-top: 12px; }
    .tally div { text-align: center; padding: 10px 4px; border-radius: 12px; background: var(--bg); }
    .tally strong { display: block; font-size: 1.3rem; }
    .tally .e { font-size: 1.4rem; }
    @media (max-width: 480px) { .month { grid-template-columns: 34px 1fr; } .days { gap: 2px; } }
</style>
@endpush

@section('content')
<a class="back" href="{{ route('mood.index') }}">&larr; Mood check-in</a>
<h1>Your year in colour</h1>
<p class="muted" style="margin:0">Each square is a day you checked in. Patterns can help you notice what affects you, like exam weeks or a good routine. Only you can see this.</p>

<div class="card" style="margin-top:20px">
    <div class="year" role="img" aria-label="Mood check-ins over the last 12 months. {{ $moods->count() }} days recorded.">
        @foreach ($months as $month)
            <div class="month">
                <span class="month-name">{{ $month->format('M') }}</span>
                <div class="days">
                    @for ($day = 1; $day <= 31; $day++)
                        @if ($day > $month->daysInMonth)
                            <span class="px none"></span>
                        @else
                            @php
                                $date = $month->clone()->day($day);
                                $mood = $moods[$date->toDateString()] ?? null;
                            @endphp
                            <span class="px {{ $date->isToday() ? 'today' : '' }}" @if ($mood) data-m="{{ $mood }}" @endif
                                  title="{{ $date->format('D j M') }}{{ $mood ? ': ' . $levels[$mood]['label'] : '' }}"></span>
                        @endif
                    @endfor
                </div>
            </div>
        @endforeach
    </div>

    <div class="legend" aria-hidden="true">
        @foreach ($levels as $value => $level)
            <span><i style="background: var(--m{{ $value }})"></i>{{ $level['label'] }}</span>
        @endforeach
        <span><i style="background: var(--bg); border:1px solid var(--line)"></i>No check-in</span>
    </div>
</div>

<div class="card">
    <h2>How often you felt each way</h2>
    <div class="tally">
        @foreach ($levels as $value => $level)
            <div>
                <span class="e" aria-hidden="true">{{ $level['emoji'] }}</span>
                <strong>{{ $counts[$value] ?? 0 }}</strong>
                <span class="muted">{{ $level['label'] }}</span>
            </div>
        @endforeach
    </div>
    <p class="hint" style="margin-top:14px">This is a record of how you said you felt, not a diagnosis. If you've been feeling low for a while, it can help to <a href="{{ route('counselling.index') }}">talk to a counsellor</a>.</p>
</div>
@endsection

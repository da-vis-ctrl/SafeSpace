@extends('layouts.app')

@section('title', 'Anonymous insights')

@push('styles')
<style>
    .ins-intro { color: var(--muted); max-width: 40rem; }
    .panel { background: var(--surface); border: 1px solid var(--line); border-radius: 18px; padding: 20px 22px; margin-top: 18px; }
    .panel h2 { font-size: 1.05rem; margin: 0 0 2px; }
    .panel .sub { margin: 0 0 16px; color: var(--muted); font-size: .93rem; }

    /* Weekly mood: one column per week, from a zero baseline, scale 0–5. */
    .cols { position: relative; display: grid; grid-template-columns: 2rem 1fr; gap: 8px; }
    .cols .axis { position: relative; height: 180px; font-size: .78rem; color: var(--muted); }
    .cols .axis span { position: absolute; right: 0; transform: translateY(50%); }
    .plot { position: relative; height: 180px; display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 6px; align-items: end; border-bottom: 1px solid var(--muted); }
    .plot .grid { position: absolute; left: 0; right: 0; border-top: 1px solid var(--line); pointer-events: none; }
    .col { position: relative; height: 100%; display: flex; align-items: flex-end; justify-content: center; }
    .col .bar { width: min(100%, 26px); background: var(--green); border-radius: 4px 4px 0 0; }
    .col .none { width: min(100%, 26px); height: 100%; border-radius: 4px 4px 0 0;
                 background: repeating-linear-gradient(135deg, transparent 0 5px, var(--line) 5px 7px); opacity: .7; }
    .col .tip { position: absolute; bottom: calc(100% + 6px); left: 50%; transform: translateX(-50%); white-space: nowrap; background: var(--ink); color: var(--surface); font-size: .8rem; padding: 4px 8px; border-radius: 6px; opacity: 0; pointer-events: none; z-index: 2; }
    .col:hover .tip, .col:focus-visible .tip { opacity: 1; }
    .col:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; border-radius: 4px; }
    .weeks { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 6px; margin: 6px 0 0 calc(2rem + 8px); font-size: .74rem; color: var(--muted); text-align: center; }
    .key { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 12px; font-size: .85rem; color: var(--muted); }
    .key i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; vertical-align: -1px; margin-right: 6px; }

    /* Horizontal bars with the value written beside each one. */
    .hbars { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
    .hbars li { display: grid; grid-template-columns: minmax(0, 1fr) minmax(10rem, 48%); gap: 12px; align-items: center; }
    .hbars .name { font-size: .95rem; }
    .hbars .track { display: flex; align-items: center; gap: 8px; min-height: 22px; }
    .hbars .fill { flex: none; height: 14px; background: var(--green); border-radius: 0 4px 4px 0; min-width: 4px; }
    .hbars .val { font-weight: 700; font-size: .92rem; }
    .hbars .hidden-val { white-space: nowrap; font-size: .88rem; color: var(--muted); font-style: italic; }

    .big { display: flex; align-items: baseline; gap: 10px; }
    .big strong { font-size: 2.2rem; line-height: 1; }
    .two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 18px; }
    details.table-view { margin-top: 12px; }
    details.table-view summary { cursor: pointer; color: var(--green); font-size: .92rem; }
    details.table-view table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: .92rem; }
    details.table-view th, details.table-view td { text-align: left; padding: 6px 4px; border-bottom: 1px solid var(--line); }
    @media (max-width: 720px) { .two { grid-template-columns: 1fr; } .hbars li { grid-template-columns: 1fr; gap: 4px; } .weeks span:nth-child(even) { visibility: hidden; } }
</style>
@endpush

@section('content')
@php $few = "Fewer than $min students"; @endphp
<a class="back" href="{{ route('admin.home') }}">&larr; Admin area</a>
<h1>Anonymous insights</h1>
<p class="ins-intro">Trends over the last {{ $weeks }} weeks. These are totals and averages only: nobody can be identified from them,
    and any number that comes from fewer than {{ $min }} different students is hidden.</p>

<section class="panel" aria-labelledby="mood-title">
    <h2 id="mood-title">Average mood, week by week</h2>
    <p class="sub">From daily check-ins, on a scale of 1 (very low) to 5 (very good).</p>

    <div class="cols">
        <div class="axis" aria-hidden="true">
            @foreach ([0, 1, 2, 3, 4, 5] as $v)<span style="bottom: {{ $v * 20 }}%">{{ $v }}</span>@endforeach
        </div>
        <div class="plot" role="img" aria-label="Average mood per week. See the table below for the numbers.">
            @foreach ([1, 2, 3, 4, 5] as $v)<span class="grid" style="bottom: {{ $v * 20 }}%"></span>@endforeach
            @foreach ($mood as $w)
                <div class="col" tabindex="0" @if ($w['term']) style="background: color-mix(in srgb, var(--green) 9%, transparent)" @endif>
                    @if ($w['average'] !== null)
                        <span class="bar" style="height: {{ $w['average'] * 20 }}%"></span>
                        <span class="tip">Week of {{ $w['week']->format('j M') }}: {{ $w['average'] }} ({{ $w['students'] }} students){{ $w['term'] ? ' · ' . $w['term'] : '' }}</span>
                    @else
                        <span class="none"></span>
                        <span class="tip">Week of {{ $w['week']->format('j M') }}: {{ strtolower($few) }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    <div class="weeks" aria-hidden="true">
        @foreach ($mood as $w)<span>{{ $w['week']->format('j M') }}</span>@endforeach
    </div>
    <div class="key"><span><i style="background: repeating-linear-gradient(135deg, transparent 0 3px, var(--muted) 3px 5px)"></i>Hidden: {{ strtolower($few) }} checked in</span><span><i style="background: color-mix(in srgb, var(--green) 25%, transparent)"></i>Shaded: a key date in the academic calendar</span></div>
    @php $marked = $mood->filter(fn ($w) => $w['term']); @endphp
    @if ($marked->isNotEmpty())
        <p class="sub" style="margin-top:8px">Key dates in this period: {{ $marked->map(fn ($w) => $w['term'] . ' (week of ' . $w['week']->format('j M') . ')')->join(', ') }}.</p>
    @endif

    <details class="table-view">
        <summary>Show as a table</summary>
        <table>
            <thead><tr><th scope="col">Week of</th><th scope="col">Average mood</th><th scope="col">Students</th></tr></thead>
            <tbody>
                @foreach ($mood as $w)
                    <tr><td>{{ $w['week']->format('j M Y') }}{{ $w['term'] ? ' (' . $w['term'] . ')' : '' }}</td><td>{{ $w['average'] ?? 'Hidden' }}</td><td>{{ $w['students'] ?? $few }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </details>
</section>

<div class="two">
    @foreach ([['rooms', 'Posts in each support room', 'room', 'posts', 'post'], ['topics', 'Counselling requests by topic', 'topic', 'requests', 'request']] as [$var, $title, $nameKey, $valKey, $unit])
        @php $rows = $$var; $max = max(1, (int) $rows->max($valKey)); @endphp
        <section class="panel" aria-labelledby="{{ $var }}-title">
            <h2 id="{{ $var }}-title">{{ $title }}</h2>
            <p class="sub">Last {{ $weeks }} weeks.</p>
            @if ($rows->isEmpty())
                <p class="muted">Nothing to show yet.</p>
            @else
                <ul class="hbars">
                    @foreach ($rows as $r)
                        <li>
                            <span class="name">{{ $r[$nameKey] }}</span>
                            <span class="track">
                                @if ($r[$valKey] !== null)
                                    <span class="fill" style="width: {{ round($r[$valKey] / $max * 80, 1) }}%"></span>
                                    <span class="val">{{ $r[$valKey] }}</span>
                                @else
                                    <span class="hidden-val">{{ $few }}</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
</div>

<div class="two">
    <section class="panel" aria-labelledby="alerts-title">
        <h2 id="alerts-title">Safety alerts</h2>
        <p class="sub">Times the safety check asked a counsellor to look, last {{ $weeks }} weeks.</p>
        <div class="big">
            @if ($alerts !== null)
                <strong>{{ $alerts }}</strong><span class="muted">alerts</span>
            @else
                <span class="hidden-val" style="color: var(--muted)">Hidden: {{ strtolower($few) }}</span>
            @endif
        </div>
        <p class="hint" style="margin-top:10px">The safety check is a placeholder until the counselling office supplies a reviewed word list.</p>
    </section>

    <section class="panel" aria-labelledby="events-title">
        <h2 id="events-title">Interest in events</h2>
        <p class="sub">Students who tapped "I'm interested".</p>
        @if ($events->isEmpty())
            <p class="muted">No events in this period.</p>
        @else
            @php $emax = max(1, (int) $events->max('interested')); @endphp
            <ul class="hbars">
                @foreach ($events as $e)
                    <li>
                        <span class="name">{{ $e['title'] }} <span class="muted" style="font-size:.85rem">{{ $e['when']->format('j M') }}</span></span>
                        <span class="track">
                            @if ($e['interested'] !== null)
                                <span class="fill" style="width: {{ round($e['interested'] / $emax * 80, 1) }}%"></span>
                                <span class="val">{{ $e['interested'] }}</span>
                            @else
                                <span class="hidden-val">{{ $few }}</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>

<p class="hint" style="margin-top:18px">The minimum group size ({{ $min }}) is set in <code>config/safespace.php</code> and should be confirmed in the data protection impact assessment.</p>
@endsection

@extends('layouts.app')

@section('title', 'Wellbeing and usage report')

@push('styles')
<style>
    .rpt { max-width: 860px; margin: 0 auto; }
    .rpt-head { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; border-bottom: 3px solid var(--green); padding-bottom: 14px; }
    .rpt-head h1 { margin: 0; font-size: 1.7rem; }
    .rpt-head .sub { color: var(--muted); margin: 4px 0 0; }
    .rpt-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .rpt-actions .btn { margin: 0; }
    .kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: 18px; }
    .kpi { border: 1px solid var(--line); border-radius: 14px; padding: 14px; background: var(--surface); }
    .kpi strong { display: block; font-size: 1.8rem; line-height: 1.1; }
    .kpi span { color: var(--muted); font-size: .88rem; }
    .rpt h2 { font-size: 1.1rem; margin: 26px 0 4px; padding-top: 10px; border-top: 1px solid var(--line); }
    .rpt .note { color: var(--muted); font-size: .9rem; margin: 0 0 10px; }
    .rpt table { width: 100%; border-collapse: collapse; font-size: .95rem; }
    .rpt th, .rpt td { text-align: left; padding: 7px 6px; border-bottom: 1px solid var(--line); }
    .rpt td.num, .rpt th.num { text-align: right; white-space: nowrap; }
    .hidden-val { color: var(--muted); font-style: italic; }
    .bars { display: grid; gap: 8px; }
    .bar-row { display: grid; grid-template-columns: minmax(7rem, 30%) 1fr 4.5rem; gap: 10px; align-items: center; font-size: .92rem; }
    .bar-track { background: var(--line); border-radius: 999px; height: 12px; overflow: hidden; }
    .bar-fill { height: 100%; background: var(--green); border-radius: 999px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .trend { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 6px; align-items: end; height: 150px; border-bottom: 1px solid var(--muted); margin-top: 8px; }
    .trend .col { display: flex; align-items: flex-end; justify-content: center; height: 100%; }
    .trend .b { width: min(100%, 28px); background: var(--green); border-radius: 4px 4px 0 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .trend .n { width: min(100%, 28px); height: 100%; border-radius: 4px 4px 0 0; background: repeating-linear-gradient(135deg, transparent 0 5px, var(--line) 5px 7px); }
    .trend-labels { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 6px; font-size: .72rem; color: var(--muted); text-align: center; margin-top: 4px; }
    .rpt-foot { margin-top: 28px; padding-top: 12px; border-top: 1px solid var(--line); color: var(--muted); font-size: .85rem; }
    @media (max-width: 720px) { .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .bar-row { grid-template-columns: 1fr 4.5rem; } .bar-row .name { grid-column: 1 / -1; } }
    @media print {
        @page { size: A4; margin: 14mm; }
        header, footer, .skip, .quick-exit, .no-print, #quick-exit { display: none !important; }
        body, main { background: #fff !important; color: #000 !important; }
        main { padding: 0 !important; max-width: none !important; }
        .kpi, .rpt h2 + *, .rpt table tr { break-inside: avoid; }
        .rpt h2 { break-after: avoid; }
        a { color: inherit; text-decoration: none; }
    }
</style>
@endpush

@section('content')
@php
    $min = $r['min'];
    $cell = fn ($x) => $x === null ? '<span class="hidden-val">hidden</span>' : e($x);
    $top = fn ($rows, $key) => max(1, (int) collect($rows)->max($key));
@endphp
<div class="rpt">
    <p class="no-print"><a class="back" href="{{ route('admin.reports') }}">&larr; Reports</a></p>

    <div class="rpt-head">
        <div>
            <h1>Wellbeing and usage report</h1>
            <p class="sub">SafeSpace · {{ $r['from']->format('j M Y') }} to {{ $r['to']->format('j M Y') }}</p>
            <p class="sub" style="font-size:.88rem">Generated {{ now()->format('j M Y, H:i') }}</p>
        </div>
        <div class="rpt-actions no-print">
            <button type="button" class="btn" onclick="window.print()">Print or save as PDF</button>
            <a class="btn btn-ghost" href="{{ route('admin.reports.csv', ['from' => $r['from']->format('Y-m-d'), 'to' => $r['to']->format('Y-m-d')]) }}">Spreadsheet</a>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><strong>{{ $r['reach']['members'] }}</strong><span>Students with an account</span></div>
        <div class="kpi"><strong>{!! $cell($r['mood']['average']) !!}</strong><span>Average mood (1 to 5)</span></div>
        <div class="kpi"><strong>{!! $cell($r['counselling']['requests']) !!}</strong><span>Counselling requests</span></div>
        <div class="kpi"><strong>@if ($r['safety']['median_hours'] !== null){{ $r['safety']['median_hours'] }} h @else<span class="hidden-val">hidden</span>@endif</strong><span>Median time to handle a safety alert</span></div>
    </div>

    <h2>Reach</h2>
    <table>
        <tr><td>Students and peer supporters with an account</td><td class="num">{{ $r['reach']['members'] }}</td></tr>
        <tr><td>New accounts in this period</td><td class="num">{{ $r['reach']['joined'] }}</td></tr>
        <tr><td>Trained peer supporters</td><td class="num">{{ $r['reach']['peer_supporters'] }}</td></tr>
    </table>

    <h2>How students are feeling</h2>
    <p class="note">From daily mood check-ins, 1 (very low) to 5 (very good). Students who checked in: {!! $cell($r['mood']['students']) !!}. Check-ins: {!! $cell($r['mood']['checkins']) !!}.</p>
    <div class="trend" role="img" aria-label="Average mood for each week in the period">
        @foreach ($r['mood']['weeks'] as $w)
            <div class="col" title="Week of {{ $w['week']->format('j M') }}: {{ $w['average'] ?? 'hidden' }}">
                @if ($w['average'] !== null)<span class="b" style="height: {{ max(2, $w['average'] / 5 * 100) }}%"></span>@else<span class="n"></span>@endif
            </div>
        @endforeach
    </div>
    <div class="trend-labels" aria-hidden="true">@foreach ($r['mood']['weeks'] as $w)<span>{{ $w['week']->format('j M') }}@if ($w['term'])<br><strong>{{ $w['term'] }}</strong>@endif</span>@endforeach</div>
    <p class="note" style="margin-top:8px">Hatched bars: fewer than {{ $min }} students checked in that week, so the figure is hidden.</p>
    @if ($r['mood']['spread'])
        <div class="bars" style="margin-top:8px">
            @php $maxSpread = max(1, max($r['mood']['spread'])); @endphp
            @foreach ($r['mood']['spread'] as $score => $count)
                <div class="bar-row"><span class="name">Check-ins scoring {{ $score }}</span><span class="bar-track"><span class="bar-fill" style="display:block; width: {{ $count / $maxSpread * 100 }}%"></span></span><strong class="num">{{ $count }}</strong></div>
            @endforeach
        </div>
    @endif

    <h2>Support rooms</h2>
    <p class="note">Posts: {!! $cell($r['rooms']['posts']) !!}. Replies: {!! $cell($r['rooms']['replies']) !!}.</p>
    <div class="bars">
        @php $maxRoom = $top($r['rooms']['by_room'], 'posts'); @endphp
        @foreach ($r['rooms']['by_room'] as $room)
            <div class="bar-row"><span class="name">{{ $room['room'] }}</span><span class="bar-track"><span class="bar-fill" style="display:block; width: {{ ($room['posts'] ?? 0) / $maxRoom * 100 }}%"></span></span><strong class="num">{!! $cell($room['posts']) !!}</strong></div>
        @endforeach
    </div>

    <h2>Counselling requests</h2>
    <p class="note">Requests in this period: {!! $cell($r['counselling']['requests']) !!}.</p>
    <table>
        <thead><tr><th>Topic</th><th class="num">Requests</th></tr></thead>
        @foreach ($r['counselling']['by_topic'] as $t)<tr><td>{{ $t['topic'] }}</td><td class="num">{!! $cell($t['requests']) !!}</td></tr>@endforeach
    </table>
    <table style="margin-top:12px">
        <thead><tr><th>Where requests are now</th><th class="num">Requests</th></tr></thead>
        @foreach ($r['counselling']['by_status'] as $s)<tr><td>{{ $s['status'] }}</td><td class="num">{!! $cell($s['requests']) !!}</td></tr>@endforeach
    </table>

    <h2>Safety alerts</h2>
    <p class="note">Alerts are raised when something a student writes suggests they may need a counsellor. A person, never the system, handles each one.</p>
    <table>
        <tr><td>Alerts raised</td><td class="num">{!! $cell($r['safety']['alerts']) !!}</td></tr>
        <tr><td>Alerts a counsellor has handled</td><td class="num">{!! $cell($r['safety']['handled']) !!}</td></tr>
        <tr><td>Median time to be handled</td><td class="num">@if ($r['safety']['median_hours'] !== null){{ $r['safety']['median_hours'] }} hours @else<span class="hidden-val">hidden</span>@endif</td></tr>
    </table>

    <h2>Wellness events</h2>
    <p class="note">{{ $r['events']['held'] }} events held, {{ $r['events']['by_students'] }} of them posted by students. {{ $r['events']['waiting'] }} waiting for a moderator right now.</p>
    @if ($r['events']['list']->isNotEmpty())
        <table>
            <thead><tr><th>Event</th><th>Date</th><th>Type</th><th class="num">Interested</th></tr></thead>
            @foreach ($r['events']['list'] as $e)
                <tr><td>{{ $e['title'] }}</td><td>{{ $e['when']->format('j M Y') }}</td><td>{{ $e['category'] }}</td><td class="num">{!! $cell($e['interested']) !!}</td></tr>
            @endforeach
        </table>
    @endif

    <h2>Help directory</h2>
    <table>
        <tr><td>Confirmed entries students can find</td><td class="num">{{ $r['directory']['entries'] }}</td></tr>
        <tr><td>Helplines</td><td class="num">{{ $r['directory']['helplines'] }}</td></tr>
        <tr><td>Hospitals, clinics and counselling places</td><td class="num">{{ $r['directory']['places'] }}</td></tr>
    </table>

    <div class="rpt-foot">
        <strong>About these figures.</strong> They are totals and averages taken from SafeSpace for the dates shown. Nobody can be identified from them: no names, aliases, posts, notes, journals or messages are used, and any figure from fewer than {{ $min }} different students is shown as "hidden". Mood is self-reported and is not a diagnosis.
    </div>
</div>
@endsection

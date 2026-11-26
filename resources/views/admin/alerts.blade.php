@extends('layouts.app')

@section('title', 'Alert response')

@section('content')
<a class="back" href="{{ route('admin.home') }}">&larr; Admin area</a>
<h1>How quickly safety alerts are handled</h1>
<p class="muted" style="max-width:42rem">A safety alert is raised when something a student writes suggests they may need a counsellor. This page shows only how fast the service responds. It never shows who an alert is about or what was written. Figures from fewer than {{ $min }} different students are hidden.</p>

@php $hide = '<span class="muted"><em>hidden</em></span>'; @endphp
<div class="grid-2" style="margin-top:16px">
    <div class="card"><div class="muted">Waiting for a counsellor right now</div><strong style="font-size:2rem">{{ $openNow }}</strong>@if ($oldestOpenHours !== null)<div class="muted">The longest has waited {{ $oldestOpenHours }} hours.</div>@endif</div>
    <div class="card"><div class="muted">Median time to be handled (last 8 weeks)</div><strong style="font-size:2rem">@if ($median !== null){{ $median }} hours @else {!! $hide !!} @endif</strong></div>
</div>

<div class="card" style="margin-top:16px">
    <h2 style="margin-top:0">Week by week</h2>
    <table style="width:100%; border-collapse:collapse">
        <thead><tr><th style="text-align:left">Week of</th><th style="text-align:right">Raised</th><th style="text-align:right">Handled</th><th style="text-align:right">Median hours to handle</th></tr></thead>
        <tbody>
            @foreach ($weeks as $w)
                <tr style="border-top:1px solid var(--line)">
                    <td style="padding:7px 0">{{ $w['week']->format('j M Y') }}</td>
                    <td style="text-align:right">{!! $w['raised'] ?? $hide !!}</td>
                    <td style="text-align:right">{!! $w['handled'] ?? $hide !!}</td>
                    <td style="text-align:right">{!! $w['median'] ?? $hide !!}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="hint" style="margin-top:12px">Counsellors see and handle each alert from their own area. Admins and moderators have no access to what an alert contains.</p>
@endsection

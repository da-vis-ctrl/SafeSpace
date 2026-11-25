@extends('layouts.app')

@section('title', 'Academy certificate')

@push('styles')
<style>
    .cert { max-width: 640px; margin: 24px auto; padding: 44px 36px; text-align: center; border: 3px double var(--green); border-radius: 18px; background: var(--surface); }
    .cert h1 { font-size: 1.9rem; margin: 6px 0 18px; }
    .cert .name { font-size: 1.6rem; font-weight: 800; color: var(--green); margin: 10px 0; }
    @media print { header, footer, .no-print, .quick-exit { display: none !important; } body { background: #fff !important; } }
</style>
@endpush

@section('content')
<p class="no-print"><a class="back" href="{{ route('academy.index') }}">&larr; Academy</a></p>
<div class="cert">
    <p class="muted" style="margin:0">SafeSpace</p>
    <h1>Peer supporter academy</h1>
    <p style="margin:0">This certifies that</p>
    <p class="name">{{ auth()->user()->alias }}</p>
    <p style="margin:0">has completed all {{ count(config('training.modules')) }} modules on listening, privacy and keeping people safe.</p>
    <p class="muted" style="margin:18px 0 0">{{ \Illuminate\Support\Carbon::parse($finishedOn)->format('j F Y') }}</p>
</div>
<p class="no-print" style="text-align:center"><button type="button" class="btn" onclick="window.print()">Print or save as PDF</button></p>
@endsection

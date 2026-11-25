@extends('layouts.app')

@section('title', 'Peer supporter academy')

@section('content')
<a class="back" href="{{ route('peer.apply') }}">&larr; Become a peer supporter</a>
<h1>Peer supporter academy</h1>
<p class="muted" style="max-width:40rem">Five short modules on listening, privacy and keeping people safe. Read each one, then answer three questions (you need {{ $passPercent }}% to pass, and you can try again). Finish them all to apply to become a peer supporter.</p>

@php $done = $progress->whereNotNull('passed_at')->count(); @endphp
<div class="card card-soft" style="margin-bottom:16px">
    <strong>{{ $done }} of {{ count($modules) }} modules done</strong>
    <div class="bar-track" style="background:var(--line); border-radius:999px; height:10px; margin-top:8px; overflow:hidden"><div style="width: {{ $done / max(1, count($modules)) * 100 }}%; height:100%; background:var(--green)"></div></div>
    @if ($finished)
        <p style="margin:10px 0 0">You've finished the academy. <a href="{{ route('academy.certificate') }}">View your certificate</a> or <a href="{{ route('peer.apply') }}">apply to become a peer supporter</a>.</p>
    @endif
</div>

<ol class="threads" style="list-style:none; padding:0">
    @foreach ($modules as $i => $module)
        @php $p = $progress->get($module['slug']); $passed = $p && $p->passed_at; @endphp
        <li>
            <a class="thread" href="{{ route('academy.show', $module['slug']) }}">
                <div class="spread">
                    <h3 style="margin:0">{{ $i + 1 }}. {{ $module['title'] }}</h3>
                    <span class="badge {{ $passed ? 'badge-accent' : 'badge-plain' }}">{{ $passed ? 'Done' : ($p ? 'Try again' : $module['minutes'] . ' min') }}</span>
                </div>
                <p class="excerpt" style="margin:6px 0 0">{{ $module['summary'] }}</p>
            </a>
        </li>
    @endforeach
</ol>
@endsection

@extends('layouts.app')

@section('title', 'Guided programmes')

@section('content')
<a class="back" href="{{ route('dashboard') }}">&larr; Home</a>
<h1>Guided programmes</h1>
<p class="muted" style="max-width:40rem">Seven small steps, at your own pace. There are no streaks and no penalties if you miss a day. These are self-help ideas, not treatment: if you need more, <a href="{{ route('counselling.team') }}">talk to a counsellor</a>.</p>

<div class="grid-2">
    @foreach ($programmes as $programme)
        @php $count = $done->get($programme['slug'], 0); @endphp
        <article class="card">
            <h2 style="margin-top:0">{{ $programme['title'] }}</h2>
            <p>{{ $programme['summary'] }}</p>
            <p class="muted" style="margin:0 0 12px">{{ $count }} of {{ count($programme['days']) }} days done</p>
            <a class="btn" style="margin:0" href="{{ route('programmes.show', $programme['slug']) }}">{{ $count ? 'Continue' : 'Start' }}</a>
        </article>
    @endforeach
</div>
<p style="margin-top:20px"><a href="{{ route('academy.index') }}">Peer supporter academy</a> <span class="muted">: training if you'd like to support other students.</span></p>
@endsection

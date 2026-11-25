@extends('layouts.app')

@section('title', $programme['title'])

@section('content')
<a class="back" href="{{ route('programmes.index') }}">&larr; Programmes</a>
<h1>{{ $programme['title'] }}</h1>
<p class="muted">{{ count($doneDays) }} of {{ count($programme['days']) }} days done. Do them in any order, whenever you like.</p>

@foreach ($programme['days'] as $i => $day)
    @php $n = $i + 1; $isDone = in_array($n, $doneDays, true); @endphp
    <section class="card {{ $n === $next ? 'card-soft' : '' }}" style="margin-top:12px" aria-labelledby="day-{{ $n }}">
        <div class="spread">
            <h2 id="day-{{ $n }}" style="margin:0; font-size:1.1rem">Day {{ $n }}: {{ $day['title'] }}</h2>
            @if ($isDone)<span class="badge badge-accent">Done</span>@elseif ($n === $next)<span class="badge badge-plain">Up next</span>@endif
        </div>
        <p style="margin:8px 0">{{ $day['text'] }}</p>
        <p style="margin:0"><strong>Try this:</strong> {{ $day['action'] }}</p>
        <form method="POST" action="{{ route('programmes.toggle', [$programme['slug'], $n]) }}" style="margin-top:10px">
            @csrf
            <button type="submit" class="btn {{ $isDone ? 'btn-ghost' : '' }}" style="margin:0">{{ $isDone ? 'Untick' : 'I did this' }}</button>
        </form>
    </section>
@endforeach
@endsection

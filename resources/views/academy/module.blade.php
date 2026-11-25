@extends('layouts.app')

@section('title', $module['title'])

@section('content')
<a class="back" href="{{ route('academy.index') }}">&larr; Academy</a>
<h1>{{ $module['title'] }}</h1>
<p class="muted">About {{ $module['minutes'] }} minutes@if ($done), and you've already passed this one@endif.</p>

<div class="card">
    @foreach ($module['sections'] as [$heading, $text])
        <h2 style="font-size:1.1rem; margin:{{ $loop->first ? '0' : '18px' }} 0 4px">{{ $heading }}</h2>
        <p style="margin:0">{{ $text }}</p>
    @endforeach
</div>

@if ($result)
    <div class="card {{ $result['passed'] ? 'card-soft' : '' }}" style="margin-top:16px" role="status">
        <h2 style="margin-top:0">{{ $result['passed'] ? 'Well done, you passed' : 'Not quite yet' }}</h2>
        <p>You got {{ $result['right'] }} of {{ $result['total'] }} right ({{ $result['percent'] }}%).@unless ($result['passed']) Read the section again and have another go. @endunless</p>
        <ol>
            @foreach ($module['quiz'] as $i => $q)
                @php $ok = (int) $result['answers'][$i] === $q['correct']; @endphp
                <li style="margin-bottom:10px"><strong>{{ $q['q'] }}</strong><br>
                    {{ $ok ? 'Correct.' : 'Not quite. Best answer: ' . $q['options'][$q['correct']] . '.' }} <span class="muted">{{ $q['why'] }}</span></li>
            @endforeach
        </ol>
        @if ($result['passed'])<a class="btn" href="{{ route('academy.index') }}">Back to the academy</a>@endif
    </div>
@endif

@unless ($result && $result['passed'])
<form method="POST" action="{{ route('academy.submit', $module['slug']) }}" class="card" style="margin-top:16px" novalidate>
    @csrf
    <h2 style="margin-top:0">Check your understanding</h2>
    @error('answers') <p class="error">{{ $message }}</p> @enderror
    @foreach ($module['quiz'] as $i => $q)
        <fieldset style="border:0; padding:0; margin:0 0 16px">
            <legend style="font-weight:700">{{ $i + 1 }}. {{ $q['q'] }}</legend>
            @foreach ($q['options'] as $j => $option)
                <label class="check"><input type="radio" name="answers[{{ $i }}]" value="{{ $j }}" @checked((string) old("answers.$i") === (string) $j) required><span>{{ $option }}</span></label>
            @endforeach
            @error("answers.$i") <p class="error">{{ $message }}</p> @enderror
        </fieldset>
    @endforeach
    <button type="submit" class="btn">Submit answers</button>
</form>
@endunless
@endsection

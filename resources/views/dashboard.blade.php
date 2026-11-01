@extends('layouts.app')

@section('title', 'Your space')

@section('content')
<div class="card">
    <h1>Welcome, {{ auth()->user()->alias }}</h1>
    <p>This is your private space. Your journal and the community rooms will appear here soon.</p>
</div>

@if (\App\Support\Moods::allowedFor(auth()->user()))
    <div class="card">
        <h2>How are you today?</h2>
        <p>A quick check-in helps you notice patterns over time. Only you can see it.</p>
        <a class="btn" href="{{ route('mood.index') }}">Check in</a>
    </div>
@endif

<div class="card">
    <h2>Need to talk to someone?</h2>
    <p>If things feel like too much right now, you don't have to handle it alone.</p>
    <a class="btn" href="{{ route('help') }}">Get help now</a>
</div>
@endsection
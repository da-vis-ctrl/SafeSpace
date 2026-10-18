@extends('layouts.app')

@section('content')
    <h1>{{ config('app.name') }}</h1>
    <p>A safe, anonymous place for university students to share, reflect and find support.</p>

    @guest
        <p><a class="btn" href="{{ route('register') }}">Join anonymously</a></p>
        <p class="hint">No name or email needed.</p>
    @endguest
@endsection

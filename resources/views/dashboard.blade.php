@extends('layouts.app')

@section('title', 'Your space')

@section('content')
<div class="card">
    <h1>Welcome, {{ auth()->user()->alias }}</h1>
    <p>This is your private space. Mood check-ins, your journal and the community rooms will appear here soon.</p>
</div>
@endsection
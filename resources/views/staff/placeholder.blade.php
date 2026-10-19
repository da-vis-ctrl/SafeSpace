@extends('layouts.app')

@section('title', $area)

@section('content')
<div class="card">
    <h1>{{ $area }}</h1>
    <p>You are signed in as <strong>{{ auth()->user()->alias }}</strong>
       ({{ auth()->user()->role->label() }}).</p>
    <div class="notice">
        This area is a placeholder. Its tools will be built once the workflows are agreed
        with the counselling office and the moderation policy is approved.
    </div>
</div>
@endsection
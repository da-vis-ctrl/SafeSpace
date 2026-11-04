@extends('layouts.app')

@section('title', 'Chat safety alert')

@section('content')
<a class="back" href="{{ route('counsellor.home') }}">&larr; Counsellor area</a>
<h1>Peer chat message</h1>
<p class="muted">You can see only this message, not the rest of the chat.</p>

<div class="card">
    <div class="meta">
        <span>From <strong style="color:var(--ink)">{{ $message->sender->alias }}</strong> ({{ $message->sender->role->label() }})</span>
        <span>{{ $message->created_at->format('l j F, g:i a') }}</span>
    </div>
    <div class="text" style="margin-top:12px; font-size:1.1rem">{{ $message->body }}</div>
    <p class="hint" style="margin-top:16px">Chat between {{ $message->conversation->student->alias }} (student) and {{ $message->conversation->supporter->alias }} (supporter).</p>
</div>

<div class="card card-soft">
    <p style="margin:0">To reach the student, you can invite them to make a counselling request, or follow the counselling office's crisis procedure.</p>
</div>
@endsection

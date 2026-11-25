@extends('layouts.app')

@section('title', 'Talk to a counsellor')

@section('content')
<div class="spread" style="align-items:flex-start">
    <div>
        <h1>Talk to a counsellor</h1>
        <p class="muted" style="margin:0">Ask for a conversation with a university counsellor. You stay anonymous: they see your alias, not your name.</p>
    </div>
    <div class="row" style="margin-top:4px">
        <a class="btn" style="margin:0" href="{{ route('counselling.team') }}">Book a session</a>
        <a class="btn btn-ghost" style="margin:0" href="{{ route('counselling.create') }}">Ask for any counsellor</a>
    </div>
</div>

@if ($requests->isEmpty())
    <div class="card" style="margin-top:20px">
        <h2>You haven't asked yet</h2>
        <p style="margin:0">When you send a request, it appears here. You can follow its progress and message your counsellor on the same page.</p>
    </div>
@else
    <ul class="threads">
        @foreach ($requests as $item)
            <li>
                <a class="thread" href="{{ route('counselling.show', $item) }}">
                    <div class="spread">
                        <h3 style="margin:0">{{ config('safespace.support_request.topics.' . $item->topic, 'Counselling request') }}</h3>
                        <span class="badge {{ $item->isOpen() ? '' : 'badge-plain' }}">{{ $item->statusLabel() }}</span>
                    </div>
                    <div class="meta" style="margin-top:8px">
                        <span>Sent {{ $item->created_at->diffForHumans() }}</span>
                        @if ($item->counsellor)<span>Counsellor: <strong style="color:var(--ink)">{{ $item->counsellor->alias }}</strong></span>@endif
                        @if ($item->status === 'scheduled' && $item->scheduled_for)<span>Session {{ $item->scheduled_for->format('D j M, g:i a') }}</span>@endif
                    </div>
                </a>
            </li>
        @endforeach
    </ul>
@endif

<div class="card card-soft" style="margin-top:20px">
    <h2>Who can see a request?</h2>
    <p style="margin:0">Only you and the counsellor who takes your request. Moderators, admins and other students can't. If you are in danger right now, don't wait for a reply: <a href="{{ route('help') }}">get help now</a>.</p>
</div>
@endsection

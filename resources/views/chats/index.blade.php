@extends('layouts.app')

@section('title', 'Chats')

@section('content')
@php $me = auth()->user(); @endphp
<div class="spread" style="align-items:flex-start">
    <div>
        <h1>Chats</h1>
        <p class="muted" style="margin:0">Your one-to-one conversations with peer supporters and mentors. Only the two of you can read them.</p>
    </div>
    @if (\App\Support\StudentArea::allows($me))
        <a class="btn" style="margin-top:4px" href="{{ route('supporters.index') }}">Find someone to talk to</a>
    @endif
</div>

@if ($conversations->isEmpty())
    <div class="card" style="margin-top:20px">
        <h2>No chats yet</h2>
        <p class="muted" style="margin:0">
            @if ($me->hasRole(\App\Enums\Role::PeerSupporter, \App\Enums\Role::Counsellor) && ! \App\Support\StudentArea::allows($me))
                Students start chats with you from your profile.
            @else
                Browse <a href="{{ route('supporters.index') }}">mentors and peer supporters</a> and choose someone who's been through something similar.
            @endif
        </p>
    </div>
@else
    <ul class="threads">
        @foreach ($conversations as $conversation)
            @php
                $iAmStudent = (int) $conversation->student_id === $me->id;
                $other = $iAmStudent ? $conversation->supporter : $conversation->student;
                $profile = $iAmStudent ? $conversation->supporter->supporterProfile : null;
                $name = $profile?->display_name ?: $other->alias;
                $unread = $conversation->isUnreadFor($me);
            @endphp
            <li>
                <a class="thread row" style="gap:14px; flex-wrap:nowrap" href="{{ route('chats.show', $conversation) }}">
                    <span class="person-mark" aria-hidden="true">{{ strtoupper(mb_substr($name, 0, 1)) }}</span>
                    <span style="flex:1; min-width:0">
                        <span class="spread">
                            <strong>{{ $name }}</strong>
                            <span class="row" style="gap:6px">
                                @if ($unread)<span class="badge">New message</span>@endif
                                @if (! $conversation->isOpen())<span class="badge badge-plain">Ended</span>@endif
                            </span>
                        </span>
                        <span class="meta">
                            <span>{{ $iAmStudent ? ($profile?->kindLabel() ?? 'Supporter') : 'Student you are supporting' }}</span>
                            <span>{{ $conversation->last_message_at ? 'Last message ' . $conversation->last_message_at->diffForHumans() : 'No messages yet' }}</span>
                        </span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
@endsection

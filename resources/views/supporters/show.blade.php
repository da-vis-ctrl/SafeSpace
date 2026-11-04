@extends('layouts.app')

@section('title', $profile->shownName())

@section('content')
@php $me = auth()->user(); $isMe = (int) $profile->user_id === $me->id; @endphp

<a class="back" href="{{ route('supporters.index') }}">&larr; Mentors and peer supporters</a>

<div class="card">
    <div class="spread" style="align-items:flex-start">
        @include('supporters.partials.person', ['profile' => $profile, 'size' => 'lg'])
        @include('supporters.partials.verified')
    </div>

    <h1 style="margin-top:20px; font-size:1.5rem">{{ $profile->headline }}</h1>
    <div class="text" style="margin-top:8px">{{ $profile->story }}</div>

    @if ($profile->credentials)
        <h2 style="margin-top:22px; font-size:1.05rem">Credentials</h2>
        <p style="margin:0">{{ $profile->credentials }}</p>
        <p class="hint">Checked by the counselling office{{ $profile->verified_at ? ' on ' . $profile->verified_at->format('j F Y') : '' }}.</p>
    @endif

    @if ($profile->topics)
        <h2 style="margin-top:22px; font-size:1.05rem">Can talk about</h2>
        <ul class="chips">
            @foreach ($profile->topics as $key)<li>{{ $topics[$key] ?? $key }}</li>@endforeach
        </ul>
    @endif
</div>

<div class="card card-soft">
    @if ($isMe)
        <p style="margin:0">This is how students see your profile. <a href="{{ route('supporter-profile.edit') }}">Edit it</a>.</p>
    @elseif (! \App\Support\StudentArea::allows($me))
        <p style="margin:0">Staff accounts can't start peer chats.</p>
    @elseif ($profile->accepting_chats)
        <h2>Talk to {{ $profile->shownName() }}</h2>
        <p>Chats stay on SafeSpace and you appear by your alias, <strong>{{ $me->alias }}</strong>. Phone numbers, emails and links can't be shared, which keeps you both safe. You can end or block the chat any time.</p>
        <form method="POST" action="{{ route('chats.start', $profile) }}">
            @csrf
            <button type="submit" class="btn">Ask to talk</button>
        </form>
    @else
        <p style="margin:0">{{ $profile->shownName() }} isn't taking new chats right now. Try another supporter, or <a href="{{ route('counselling.index') }}">talk to a counsellor</a>.</p>
    @endif
</div>
@endsection

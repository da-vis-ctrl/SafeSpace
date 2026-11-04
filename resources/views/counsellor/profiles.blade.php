@extends('layouts.app')

@section('title', 'Supporter and mentor profiles')

@section('content')
<a class="back" href="{{ route('counsellor.home') }}">&larr; Counsellor area</a>
<h1>Supporter and mentor profiles</h1>
<p class="muted">Students only see profiles you've checked. Check that stories don't identify anyone else, and that any credentials and real names are genuine.</p>

<h2 style="margin-top:24px">To check</h2>
@forelse ($waiting as $profile)
    <div class="card" style="margin-top:12px">
        <div class="spread">
            @include('supporters.partials.person', ['profile' => $profile])
            <span class="muted">Updated {{ $profile->updated_at->diffForHumans() }}</span>
        </div>
        <h3 style="margin-top:14px">{{ $profile->headline }}</h3>
        <div class="text">{{ $profile->story }}</div>
        @if ($profile->credentials)<p><strong>Credentials:</strong> {{ $profile->credentials }}</p>@endif
        @if ($profile->display_name)<p class="notice">Wants to show the real name <strong>{{ $profile->display_name }}</strong>. Please confirm it's genuine.</p>@endif
        <form method="POST" action="{{ route('counsellor.profiles.update', $profile) }}">
            @csrf @method('PUT')
            <input type="hidden" name="verify" value="1">
            <button type="submit" class="btn">Mark as checked</button>
        </form>
    </div>
@empty
    <div class="card" style="margin-top:12px"><p class="muted" style="margin:0">Nothing to check.</p></div>
@endforelse

@if ($verified->isNotEmpty())
    <h2 style="margin-top:28px">Checked</h2>
    <ul class="threads">
        @foreach ($verified as $profile)
            <li style="padding:14px 20px" class="spread">
                <span>
                    <strong>{{ $profile->shownName() }}</strong> <span class="muted">{{ $profile->kindLabel() }}, checked by {{ $profile->verifier?->alias ?? 'a counsellor' }} {{ $profile->verified_at?->diffForHumans() }}</span>
                </span>
                <form method="POST" action="{{ route('counsellor.profiles.update', $profile) }}" style="margin:0">
                    @csrf @method('PUT')
                    <input type="hidden" name="verify" value="0">
                    <button type="submit" class="btn-link danger">Remove from directory</button>
                </form>
            </li>
        @endforeach
    </ul>
@endif
@endsection

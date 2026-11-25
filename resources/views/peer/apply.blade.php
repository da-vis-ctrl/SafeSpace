@extends('layouts.app')

@section('title', 'Become a peer supporter')

@section('content')
<h1>Become a peer supporter</h1>
<p class="muted">Peer supporters are students who've been through hard times and want to help others through theirs. You listen, share what helped you, and point people to a counsellor when they need more.</p>

@if ($isPeer)
    <div class="card card-soft" style="margin-top:20px">
        <h2>You're a peer supporter</h2>
        <p>Thank you. Set up your profile so students can find you. A counsellor checks it before it's shown.</p>
        <a class="btn" href="{{ route('supporter-profile.edit') }}">Set up my profile</a>
    </div>
@elseif ($latest && $latest->status === 'pending')
    <div class="card" style="margin-top:20px">
        <h2>Your application is with the counselling team</h2>
        <p>You applied {{ $latest->created_at->diffForHumans() }}. The counselling office will be in touch about training before you're approved.</p>
        <form method="POST" action="{{ route('peer.apply.withdraw', $latest) }}">
            @csrf
            <button type="submit" class="btn btn-ghost">Withdraw my application</button>
        </form>
    </div>
@else
    @if ($latest && $latest->status === 'declined')
        <div class="notice">
            Your last application wasn't approved this time.@if ($latest->decision_note) The counselling team said: "{{ $latest->decision_note }}"@endif You're welcome to apply again.
        </div>
    @endif

    @if ($academyRequired)
        <div class="card {{ $academyDone >= $academyTotal ? 'card-soft' : '' }}" style="margin-bottom:16px">
            <strong>Peer supporter academy: {{ $academyDone }} of {{ $academyTotal }} modules done</strong>
            <p style="margin:6px 0 0">@if ($academyDone >= $academyTotal)You've finished the academy, so you can apply below.@else Finish the five short modules before you apply. <a href="{{ route('academy.index') }}">Open the academy</a>.@endif</p>
        </div>
    @endif

    <div class="grid-2">
        <div class="card">
            <h2>What peer supporters do</h2>
            <ul style="margin:0; padding-left:20px">
                <li>Listen without judging</li>
                <li>Share what helped them, not what someone "should" do</li>
                <li>Encourage a counsellor when things are serious</li>
                <li>Keep chats on SafeSpace</li>
            </ul>
        </div>
        <div class="card">
            <h2>What they don't do</h2>
            <ul style="margin:0; padding-left:20px">
                <li>Diagnose or give medical advice</li>
                <li>Promise to keep someone's danger secret</li>
                <li>Swap phone numbers or meet off the platform</li>
                <li>Take the place of a counsellor</li>
            </ul>
        </div>
    </div>

    <div class="card">
        <h2>Apply</h2>
        <p class="hint" style="margin-top:0">Counsellors read your application. It isn't shown to other students.</p>
        <form method="POST" action="{{ route('peer.apply.store') }}" novalidate>
            @csrf
            <label for="motivation">Why would you like to support other students?</label>
            <textarea id="motivation" name="motivation" rows="5" maxlength="2000" required @error('motivation') aria-invalid="true" aria-describedby="motivation-error" @enderror>{{ old('motivation') }}</textarea>
            @error('motivation') <p class="error" id="motivation-error">{{ $message }}</p> @enderror

            <label for="experience">Anything you've been through that you could help others with? <span class="muted">(optional)</span></label>
            <textarea id="experience" name="experience" rows="4" maxlength="2000">{{ old('experience') }}</textarea>

            <label for="availability">When are you usually free? <span class="muted">(optional)</span></label>
            <input id="availability" name="availability" type="text" maxlength="120" value="{{ old('availability') }}" placeholder="For example: weekday evenings">

            <label class="check">
                <input type="checkbox" name="agree" value="1" @checked(old('agree')) @error('agree') aria-invalid="true" @enderror>
                <span>I've read what peer supporters do and don't do, and I'll complete the counselling office's training before I start.</span>
            </label>
            @error('agree') <p class="error">{{ $message }}</p> @enderror

            <button type="submit" class="btn">Send application</button>
        </form>
    </div>
@endif
@endsection

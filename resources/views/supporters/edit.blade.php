@extends('layouts.app')

@section('title', 'My supporter profile')

@section('content')
@php $shareName = old('share_name', $profile->display_name ? 1 : 0); @endphp

<h1>My supporter profile</h1>
<p class="muted">Students see this when choosing who to talk to.
    @if ($profile->exists)
        @if ($profile->is_verified)
            <strong style="color:var(--green)">Checked and visible to students.</strong>
        @else
            <strong>Waiting for a counsellor to check it.</strong> Students can't see it yet.
        @endif
    @endif
</p>

<div class="card">
    <form method="POST" action="{{ route('supporter-profile.update') }}" novalidate>
        @csrf
        @method('PUT')

        <fieldset style="border:0; padding:0; margin:0">
            <legend><strong>I am a</strong></legend>
            <label class="check"><input type="radio" name="kind" value="peer" @checked(old('kind', $profile->kind) === 'peer')><span><strong>Peer supporter</strong>: a student sharing what helped me</span></label>
            <label class="check"><input type="radio" name="kind" value="mentor" @checked(old('kind', $profile->kind) === 'mentor')><span><strong>Mentor</strong>: further along (a graduate, staff or professional) with experience to share</span></label>
        </fieldset>

        <label class="check" style="margin-top:20px">
            <input type="checkbox" name="share_name" value="1" @checked($shareName) id="share_name">
            <span>Show my real name instead of my alias, <strong>{{ auth()->user()->alias }}</strong></span>
        </label>
        <p class="hint">Optional. Mentors often choose this. Every student will be able to see the name you type.</p>
        <label for="display_name">Name to show</label>
        <input id="display_name" name="display_name" type="text" maxlength="80" value="{{ old('display_name', $profile->display_name) }}" @error('display_name') aria-invalid="true" aria-describedby="display_name-error" @enderror>
        @error('display_name') <p class="error" id="display_name-error">{{ $message }}</p> @enderror

        <label for="headline">One line about how you can help</label>
        <input id="headline" name="headline" type="text" maxlength="120" required value="{{ old('headline', $profile->headline) }}" placeholder="For example: I failed a unit in first year and came back from it" @error('headline') aria-invalid="true" aria-describedby="headline-error" @enderror>
        @error('headline') <p class="error" id="headline-error">{{ $message }}</p> @enderror

        <label for="story">Your story</label>
        <textarea id="story" name="story" rows="7" maxlength="3000" required @error('story') aria-invalid="true" aria-describedby="story-error" @enderror>{{ old('story', $profile->story) }}</textarea>
        <p class="hint">What you went through and what helped. Don't include anything that identifies someone else.</p>
        @error('story') <p class="error" id="story-error">{{ $message }}</p> @enderror

        <label for="credentials">Credentials <span class="muted">(mentors, optional)</span></label>
        <input id="credentials" name="credentials" type="text" maxlength="255" value="{{ old('credentials', $profile->credentials) }}" placeholder="For example: BA Psychology, trained peer mentor (2025)">
        <p class="hint">The counselling office checks these before they're shown.</p>

        <fieldset style="border:0; padding:0; margin:20px 0 0">
            <legend><strong>Topics you can talk about</strong></legend>
            @foreach ($topics as $key => $label)
                <label class="check" style="margin-top:6px"><input type="checkbox" name="topics[]" value="{{ $key }}" @checked(in_array($key, old('topics', $profile->topics ?? []), true))><span>{{ $label }}</span></label>
            @endforeach
        </fieldset>

        <label class="check" style="margin-top:20px">
            <input type="checkbox" name="accepting_chats" value="1" @checked(old('accepting_chats', $profile->accepting_chats))>
            <span>I'm taking new chats</span>
        </label>

        <p class="hint" style="margin-top:16px">Changing your story, credentials or name sends the profile back to a counsellor to check.</p>
        <button type="submit" class="btn">Save profile</button>
    </form>
</div>
@endsection

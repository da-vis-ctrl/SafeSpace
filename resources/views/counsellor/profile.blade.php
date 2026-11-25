@extends('layouts.app')

@section('title', 'My profile')

@section('content')
<a class="back" href="{{ route('counsellor.home') }}">&larr; Counsellor area</a>
<h1>My profile and booking settings</h1>
<p class="muted" style="max-width:40rem">This is what students see on "Meet the counselling team". Students stay anonymous to you, but your chosen name is shown to them. <a href="{{ route('counsellor.availability') }}">Set your hours</a> so students can book.</p>

<form method="POST" action="{{ route('counsellor.profile.update') }}" class="card" novalidate>
    @csrf @method('PUT')

    <label for="display_name">Name students will see</label>
    <input id="display_name" name="display_name" type="text" maxlength="60" required value="{{ old('display_name', $profile->display_name) }}" @error('display_name') aria-invalid="true" @enderror>
    @error('display_name') <p class="error">{{ $message }}</p> @enderror

    <label for="title">Title <span class="muted">(optional)</span></label>
    <input id="title" name="title" type="text" maxlength="80" value="{{ old('title', $profile->title) }}" placeholder="For example: Counselling psychologist">

    <label for="bio">A few words about you <span class="muted">(optional)</span></label>
    <textarea id="bio" name="bio" rows="3" maxlength="500">{{ old('bio', $profile->bio) }}</textarea>

    <div class="grid-2" style="margin-top:0">
        <div>
            <label for="specialties">Helps with</label>
            <input id="specialties" name="specialties" type="text" maxlength="160" value="{{ old('specialties', $profile->specialties) }}" placeholder="Exam stress, sleep, loneliness">
        </div>
        <div>
            <label for="languages">Languages</label>
            <input id="languages" name="languages" type="text" maxlength="80" value="{{ old('languages', $profile->languages) }}" placeholder="English, Kiswahili">
        </div>
    </div>

    <fieldset style="border:0; padding:0; margin:16px 0 0">
        <legend style="font-weight:700">Ways students can talk to you</legend>
        @foreach ($modeLabels as $key => $label)
            <label class="check"><input type="checkbox" name="modes[]" value="{{ $key }}" @checked(in_array($key, old('modes', $profile->modes ?? []), true))><span>{{ $label }}</span></label>
        @endforeach
        @error('modes') <p class="error">{{ $message }}</p> @enderror
    </fieldset>

    <label for="meeting_url">Your Google Meet or Teams link</label>
    <input id="meeting_url" name="meeting_url" type="url" maxlength="255" value="{{ old('meeting_url', $profile->meeting_url) }}" placeholder="https://meet.google.com/abc-defg-hij" @error('meeting_url') aria-invalid="true" @enderror>
    <p class="hint">Students see it only from {{ config('safespace.booking.join_minutes_before') }} minutes before their session. Use a standing room link that you control.</p>
    @error('meeting_url') <p class="error">{{ $message }}</p> @enderror

    <label for="office_note">Where in-person sessions happen <span class="muted">(optional)</span></label>
    <input id="office_note" name="office_note" type="text" maxlength="120" value="{{ old('office_note', $profile->office_note) }}" placeholder="Counselling office, Block B, first floor">

    <div class="grid-2" style="margin-top:0">
        <div>
            <label for="session_minutes">Session length (minutes)</label>
            <input id="session_minutes" name="session_minutes" type="number" min="15" max="120" step="5" required value="{{ old('session_minutes', $profile->session_minutes) }}">
            @error('session_minutes') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="min_notice_hours">Minimum notice (hours)</label>
            <input id="min_notice_hours" name="min_notice_hours" type="number" min="0" max="72" required value="{{ old('min_notice_hours', $profile->min_notice_hours) }}">
        </div>
        <div>
            <label for="max_days_ahead">Book up to (days ahead)</label>
            <input id="max_days_ahead" name="max_days_ahead" type="number" min="1" max="60" required value="{{ old('max_days_ahead', $profile->max_days_ahead) }}">
        </div>
    </div>

    <label class="check" style="margin-top:16px"><input type="checkbox" name="is_listed" value="1" @checked(old('is_listed', $profile->is_listed))><span><strong>Show me to students</strong> and let them book me.</span></label>

    <button type="submit" class="btn">Save</button>
</form>
@endsection

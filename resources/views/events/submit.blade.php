@extends('layouts.app')

@section('title', 'Post an event')

@section('content')
<a class="back" href="{{ route('events.index') }}">&larr; Wellness events</a>

<div class="card">
    <h1>Post an event</h1>
    <p class="muted" style="margin-top:0">A study group, a walk, a club talk, a fun day: anything that helps students feel less alone. A moderator looks at every event before other students can see it.</p>

    <div class="notice">
        <strong>Keep it safe and private.</strong>
        Your alias is shown as the organiser, never your name. Please don't put phone numbers, emails, links or social media names in the description or on the poster. Say where to meet and when instead. A club or office enquiries number can go in its own box below.
    </div>

    <form method="POST" action="{{ route('events.submit.store') }}" enctype="multipart/form-data" novalidate>
        @csrf

        <label for="title">Title</label>
        <input id="title" name="title" type="text" maxlength="120" required value="{{ old('title') }}" @error('title') aria-invalid="true" @enderror>
        @error('title') <p class="error">{{ $message }}</p> @enderror

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="category">Type</label>
                <select id="category" name="category">
                    @foreach (config('safespace.event_categories') as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', 'activity') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="campus_id">Campus</label>
                <select id="campus_id" name="campus_id">
                    <option value="">All campuses</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected((int) old('campus_id', auth()->user()->campus_id) === $campus->id)>{{ $campus->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <label for="location">Where</label>
        <input id="location" name="location" type="text" maxlength="150" required value="{{ old('location') }}" placeholder="For example: Library steps, or Online" @error('location') aria-invalid="true" @enderror>
        @error('location') <p class="error">{{ $message }}</p> @enderror

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="starts_at">Starts</label>
                <input id="starts_at" name="starts_at" type="datetime-local" required value="{{ old('starts_at') }}" @error('starts_at') aria-invalid="true" @enderror>
                @error('starts_at') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="ends_at">Ends <span class="muted">(optional)</span></label>
                <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}" @error('ends_at') aria-invalid="true" @enderror>
                @error('ends_at') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="6" maxlength="3000" required @error('description') aria-invalid="true" @enderror>{{ old('description') }}</textarea>
        @error('description') <p class="error">{{ $message }}</p> @enderror

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="contact_name">Who to ask <span class="muted">(optional)</span></label>
                <input id="contact_name" name="contact_name" type="text" maxlength="60" value="{{ old('contact_name') }}" placeholder="For example: Drama Club" @error('contact_name') aria-invalid="true" @enderror>
                @error('contact_name') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="contact_phone">Enquiries number <span class="muted">(optional)</span></label>
                <input id="contact_phone" name="contact_phone" type="tel" inputmode="tel" maxlength="20" value="{{ old('contact_phone') }}" @error('contact_phone') aria-invalid="true" @enderror>
                @error('contact_phone') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>
        <label class="check"><input type="checkbox" name="contact_shared" value="1" @checked(old('contact_shared'))><span>This is a club, office or shared number. It is <strong>not my personal number</strong>.</span></label>
        @error('contact_shared') <p class="error">{{ $message }}</p> @enderror
        <p class="hint">Everyone who can see the event will see this number, so please never use your own. Leave both blank if you'd rather not add one.</p>

        @if ($canUsePosters)
            <label for="poster">Poster <span class="muted">(optional)</span></label>
            <input id="poster" name="poster" type="file" accept="image/jpeg,image/png,image/webp" @error('poster') aria-invalid="true" @enderror>
            <p class="hint">A JPG, PNG or WebP picture. We save a clean copy, so hidden details such as the place a photo was taken are removed.</p>
            @error('poster') <p class="error">{{ $message }}</p> @enderror

            <label for="poster_alt">Describe the poster <span class="muted">(needed if you add one)</span></label>
            <input id="poster_alt" name="poster_alt" type="text" maxlength="160" value="{{ old('poster_alt') }}" placeholder="For example: Green poster with the words Sunset walk and talk" @error('poster_alt') aria-invalid="true" @enderror>
            @error('poster_alt') <p class="error">{{ $message }}</p> @enderror
        @else
            <p class="hint">Posters can't be added on this server yet, but you can still post the event.</p>
        @endif

        <button type="submit" class="btn">Send for review</button>
    </form>
</div>
@endsection

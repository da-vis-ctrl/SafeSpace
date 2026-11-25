@extends('layouts.app')

@section('title', $event->exists ? 'Edit event' : 'Add an event')

@section('content')
<a class="back" href="{{ route('events.manage') }}">&larr; Manage events</a>

<div class="card">
    <h1>{{ $event->exists ? 'Edit event' : 'Add an event' }}</h1>
    <form method="POST" action="{{ $event->exists ? route('events.update', $event) : route('events.store') }}" novalidate>
        @csrf
        @if ($event->exists) @method('PUT') @endif

        <label for="title">Title</label>
        <input id="title" name="title" type="text" maxlength="120" required value="{{ old('title', $event->title) }}" @error('title') aria-invalid="true" @enderror>
        @error('title') <p class="error">{{ $message }}</p> @enderror

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="category">Type</label>
                <select id="category" name="category">
                    @foreach (config('safespace.event_categories') as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $event->category) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="campus_id">Campus</label>
                <select id="campus_id" name="campus_id">
                    <option value="">All campuses</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected((int) old('campus_id', $event->campus_id) === $campus->id)>{{ $campus->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="contact_name">Who to ask <span class="muted">(optional)</span></label>
                <input id="contact_name" name="contact_name" type="text" maxlength="60" value="{{ old('contact_name', $event->contact_name) }}" placeholder="For example: Counselling office">
            </div>
            <div>
                <label for="contact_phone">Enquiries number <span class="muted">(optional)</span></label>
                <input id="contact_phone" name="contact_phone" type="tel" inputmode="tel" maxlength="20" value="{{ old('contact_phone', $event->contact_phone) }}" placeholder="For example: 0712 345 678" @error('contact_phone') aria-invalid="true" @enderror>
                @error('contact_phone') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>

        <label for="location">Where</label>
        <input id="location" name="location" type="text" maxlength="150" required value="{{ old('location', $event->location) }}" placeholder="For example: Counselling office, Block B, or Online" @error('location') aria-invalid="true" @enderror>
        @error('location') <p class="error">{{ $message }}</p> @enderror

        <div class="grid-2" style="margin-top:0">
            <div>
                <label for="starts_at">Starts</label>
                <input id="starts_at" name="starts_at" type="datetime-local" required value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}" @error('starts_at') aria-invalid="true" @enderror>
                @error('starts_at') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="ends_at">Ends <span class="muted">(optional)</span></label>
                <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}" @error('ends_at') aria-invalid="true" @enderror>
                @error('ends_at') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="6" maxlength="3000" required @error('description') aria-invalid="true" @enderror>{{ old('description', $event->description) }}</textarea>
        @error('description') <p class="error">{{ $message }}</p> @enderror

        <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $event->is_published))><span>Show this event to students</span></label>

        <button type="submit" class="btn">{{ $event->exists ? 'Save changes' : 'Add event' }}</button>
    </form>
</div>
@endsection

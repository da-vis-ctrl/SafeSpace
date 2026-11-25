@extends('layouts.app')

@section('title', 'Room tips')

@section('content')
<a class="back" href="{{ route('counsellor.home') }}">&larr; Counsellor area</a>
<h1>Tips for the rooms</h1>
<p class="muted" style="max-width:40rem">Short, kind tips from the counselling team, shown at the top of a room. Keep them general: never respond to one person's post here.</p>

<form method="POST" action="{{ route('counsellor.tips.store') }}" class="card" novalidate>
    @csrf
    <label for="room_id">Show in</label>
    <select id="room_id" name="room_id">
        <option value="">Every room</option>
        @foreach ($rooms as $room)<option value="{{ $room->id }}" @selected((string) old('room_id') === (string) $room->id)>{{ $room->name }}</option>@endforeach
    </select>
    <label for="body">Tip <span class="muted">(up to 300 characters)</span></label>
    <textarea id="body" name="body" rows="3" maxlength="300" required @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
    @error('body') <p class="error">{{ $message }}</p> @enderror
    <button type="submit" class="btn">Add tip</button>
</form>

<h2 style="margin-top:24px">Current tips</h2>
@forelse ($tips as $tip)
    <div class="card spread" style="margin-top:8px">
        <span>{{ $tip->body }}<span class="muted" style="display:block; font-size:.88rem">{{ $tip->room?->name ?? 'Every room' }}</span></span>
        <form method="POST" action="{{ route('counsellor.tips.destroy', $tip) }}" class="inline-form">@csrf @method('DELETE')<button type="submit" class="btn-link danger">Remove</button></form>
    </div>
@empty
    <p class="muted">No tips yet.</p>
@endforelse
@endsection

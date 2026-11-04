@extends('layouts.app')

@section('title', 'Write a post')

@section('content')
<a class="back" href="{{ route('rooms.show', $room) }}">&larr; Back to {{ $room->name }}</a>

<div class="card">
    <h1>Write a post</h1>
    <p class="muted" style="margin-top:0">In <strong>{{ $room->name }}</strong> · other students will see your alias, <strong>{{ auth()->user()->alias }}</strong></p>

    <div class="notice" style="margin:0 0 4px">
        Please don't share your real name, phone number, registration number or anyone else's details.
        Be kind: everyone here is going through something.
    </div>

    <form method="POST" action="{{ route('posts.store', $room) }}" novalidate>
        @csrf

        <label for="title">Title</label>
        <input id="title" name="title" type="text" maxlength="150" required value="{{ old('title') }}"
               @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
        @error('title') <p class="error" id="title-error">{{ $message }}</p> @enderror

        <label for="body">What would you like to share?</label>
        <textarea id="body" name="body" rows="8" maxlength="5000" required
                  @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body') }}</textarea>
        @error('body') <p class="error" id="body-error">{{ $message }}</p> @enderror

        <button type="submit" class="btn">Post</button>
    </form>
</div>
@endsection

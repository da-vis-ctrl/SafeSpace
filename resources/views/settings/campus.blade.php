@extends('layouts.app')

@section('title', 'My campus')

@section('content')
<a class="back" href="{{ route('settings.show') }}">&larr; Settings</a>

<div class="card">
    <h1>My campus</h1>
    <p>Choosing your campus is optional. It helps us send a counselling request to the right counsellors
       and show help near you first.</p>
    <p class="hint">Your campus is never shown on your posts, your profile or to other students.</p>

    <form method="POST" action="{{ route('settings.campus') }}" novalidate>
        @csrf
        @method('PUT')

        <label for="campus_id">Campus</label>
        <select id="campus_id" name="campus_id" @error('campus_id') aria-invalid="true" aria-describedby="campus_id-error" @enderror>
            <option value="">I'd rather not say</option>
            @foreach ($campuses as $campus)
                <option value="{{ $campus->id }}" @selected((int) old('campus_id', $user->campus_id) === $campus->id)>{{ $campus->name }}</option>
            @endforeach
        </select>
        @error('campus_id')
            <p class="error" id="campus_id-error">{{ $message }}</p>
        @enderror

        <button type="submit" class="btn">Save</button>
    </form>
</div>
@endsection

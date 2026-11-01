@extends('layouts.app')

@section('title', 'Download my data')

@section('content')
<a class="back" href="{{ route('settings.show') }}">&larr; Settings</a>

<div class="card">
    <h1>Download my data</h1>
    <p>Get a copy of everything {{ config('app.name') }} holds about your account, including your mood check-ins,
       journal, posts and counselling requests, as one file.</p>
    <div class="notice">The file includes your private journal. Save it somewhere only you can open.</div>

    <form method="POST" action="{{ route('settings.export') }}" novalidate>
        @csrf

        <label for="current_password">Current password</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
               @error('current_password', 'export') aria-invalid="true" aria-describedby="current_password-error" @enderror>
        @error('current_password', 'export')
            <p class="error" id="current_password-error">{{ $message }}</p>
        @enderror

        <button class="btn" type="submit">Download my data</button>
    </form>
</div>
@endsection
@extends('layouts.app')

@section('title', 'Change password')

@section('content')
<a class="back" href="{{ route('settings.show') }}">&larr; Settings</a>

<div class="card">
    <h1>Change password</h1>
    <p>Changing your password signs you out on every other device.</p>

    <form method="POST" action="{{ route('settings.password') }}" novalidate>
        @csrf
        @method('PUT')

        <label for="current_password">Current password</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
               @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
        @error('current_password')
            <p class="error" id="current_password-error">{{ $message }}</p>
        @enderror

        <label for="password">New password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required
               aria-describedby="password-hint @error('password') password-error @enderror"
               @error('password') aria-invalid="true" @enderror>
        <p class="hint" id="password-hint">At least 10 characters, with letters and numbers.</p>
        @error('password')
            <p class="error" id="password-error">{{ $message }}</p>
        @enderror

        <label for="password_confirmation">New password again</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <button class="btn" type="submit">Change password</button>
    </form>
</div>
@endsection
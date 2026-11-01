@extends('layouts.app')

@section('title', 'Forgot your password?')

@section('content')
<div class="card">
    <h1>Forgot your password?</h1>
    <p>Use one of the recovery codes you saved when you joined. Each code works once.</p>

    <form method="POST" action="{{ route('password.forgot.store') }}" novalidate>
        @csrf

        <label for="alias">Your alias</label>
        <input id="alias" name="alias" type="text" value="{{ old('alias') }}" autocomplete="username" required autofocus
               @error('alias') aria-invalid="true" aria-describedby="alias-error" @enderror>
        @error('alias')
            <p class="error" id="alias-error">{{ $message }}</p>
        @enderror

        <label for="recovery_code">One recovery code</label>
        <input id="recovery_code" name="recovery_code" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" required
               aria-describedby="recovery_code-hint @error('recovery_code') recovery_code-error @enderror"
               @error('recovery_code') aria-invalid="true" @enderror>
        <p class="hint" id="recovery_code-hint">For example K7PQ-3MXA. Capitals and spaces don't matter.</p>
        @error('recovery_code')
            <p class="error" id="recovery_code-error">{{ $message }}</p>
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

    <p><a href="{{ route('login') }}">Back to log in</a></p>
</div>
@endsection
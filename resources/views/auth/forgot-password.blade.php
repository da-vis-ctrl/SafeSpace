@extends('layouts.app')

@section('title', 'Forgot your password?')

@section('content')
<div class="card">
    <h1>Forgot your password?</h1>
    <p>Use one of the recovery codes you saved when you joined. Each code works once.</p>

    <form method="POST" action="{{ route('password.forgot.store') }}">
        @csrf

        <p>
            <label for="alias">Your alias</label><br>
            <input id="alias" name="alias" type="text" value="{{ old('alias') }}"
                   autocomplete="username" required autofocus>
        </p>
        @error('alias')
            <p style="color:#b42318">{{ $message }}</p>
        @enderror

        <p>
            <label for="recovery_code">One recovery code (for example K7PQ-3MXA)</label><br>
            <input id="recovery_code" name="recovery_code" type="text"
                   autocomplete="off" autocapitalize="characters" spellcheck="false" required>
        </p>
        @error('recovery_code')
            <p style="color:#b42318">{{ $message }}</p>
        @enderror

        <p>
            <label for="password">New password (at least 10 characters, with letters and numbers)</label><br>
            <input id="password" name="password" type="password" autocomplete="new-password" required>
        </p>
        @error('password')
            <p style="color:#b42318">{{ $message }}</p>
        @enderror

        <p>
            <label for="password_confirmation">New password again</label><br>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   autocomplete="new-password" required>
        </p>

        <p><button class="btn" type="submit">Change password</button></p>
    </form>

    <p><a href="{{ route('login') }}">Back to log in</a></p>
</div>
@endsection
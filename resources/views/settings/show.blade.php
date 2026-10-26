@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<div class="card">
    <h1>Settings</h1>
    <p>Alias: <strong>{{ $user->alias }}</strong> · Account type: {{ $user->role->label() }}</p>
    <p>You have <strong>{{ $codesLeft }}</strong> unused recovery {{ \Illuminate\Support\Str::plural('code', $codesLeft) }}.</p>
</div>

<div class="card" style="margin-top:16px">
    <h2>Change password</h2>

    <form method="POST" action="{{ route('settings.password') }}">
        @csrf
        @method('PUT')

        <p>
            <label for="current_password">Current password</label><br>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        </p>
        @error('current_password')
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
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </p>

        <p><button class="btn" type="submit">Change password</button></p>
    </form>
</div>
@endsection
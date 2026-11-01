@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<div class="card">
    <h1>Settings</h1>
    <p>Alias: <strong>{{ $user->alias }}</strong> · Account type: {{ $user->role->label() }}</p>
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

<div class="card" style="margin-top:16px">
    <h2>Recovery codes</h2>
    <p>You have <strong>{{ $codesLeft }}</strong> unused recovery {{ \Illuminate\Support\Str::plural('code', $codesLeft) }}.</p>

    @if ($codesLeft <= 2)
        <div class="notice" role="status">
            You're running low. Create new codes so you can still get back in if you forget your password.
        </div>
    @endif

    <p>Creating new codes makes <strong>all</strong> your old codes stop working. You'll see the new ones once.</p>

    <form method="POST" action="{{ route('settings.recovery-codes') }}">
        @csrf

        <p>
            <label for="codes_current_password">Current password</label><br>
            <input id="codes_current_password" name="current_password" type="password" autocomplete="current-password" required>
        </p>
        @error('current_password', 'recoveryCodes')
            <p style="color:#b42318">{{ $message }}</p>
        @enderror

        <p><button class="btn" type="submit">Create new recovery codes</button></p>
    </form>
</div>
@endsection
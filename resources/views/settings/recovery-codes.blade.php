@extends('layouts.app')

@section('title', 'Recovery codes')

@section('content')
<a class="back" href="{{ route('settings.show') }}">&larr; Settings</a>

<div class="card">
    <h1>Recovery codes</h1>
    <p>You have <strong>{{ $codesLeft }}</strong> unused recovery {{ \Illuminate\Support\Str::plural('code', $codesLeft) }}.</p>

    @if ($codesLeft === 0)
        <div class="notice" role="status">
            You have no recovery codes left. Create new ones now, or you won't be able to get back in if you forget your password.
        </div>
    @elseif ($codesLeft <= 2)
        <div class="notice" role="status">
            You're running low. Create new codes so you can still get back in if you forget your password.
        </div>
    @endif 

    <p>Creating new codes makes <strong>all</strong> your old codes stop working. You'll see the new ones once.</p>

    <form method="POST" action="{{ route('settings.recovery-codes') }}" novalidate>
        @csrf

        <label for="current_password">Current password</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
               @error('current_password', 'recoveryCodes') aria-invalid="true" aria-describedby="current_password-error" @enderror>
        @error('current_password', 'recoveryCodes')
            <p class="error" id="current_password-error">{{ $message }}</p>
        @enderror

        <button class="btn" type="submit">Create new recovery codes</button>
    </form>
</div>
@endsection
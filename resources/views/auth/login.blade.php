@extends('layouts.app')

@section('title', 'Log in')

@section('content')
<div class="card">
    <h1>Log in</h1>
    <p>Use the alias you were given when you joined.</p>

    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf

        <label for="alias">Your alias</label>
        <input id="alias" name="alias" type="text" value="{{ old('alias') }}" autocomplete="username" required autofocus
               @error('alias') aria-invalid="true" aria-describedby="alias-error" @enderror>
        @error('alias')
            <p class="error" id="alias-error">{{ $message }}</p>
        @enderror

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required
               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
        @error('password')
            <p class="error" id="password-error">{{ $message }}</p>
        @enderror

        <button class="btn" type="submit">Log in</button>
    </form>

    <p><a href="{{ route('password.forgot') }}">Forgot your password?</a></p>
    <p>New here? <a href="{{ route('register') }}">Join anonymously</a></p>
</div>
@endsection
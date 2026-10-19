@extends('layouts.app')

@section('title', 'Log in')

@section('content')
<div class="card">
    <h1>Log in</h1>
    <p>Use the alias you were given when you joined.</p>

    <form method="POST" action="{{ route('login.store') }}">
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
            <label for="password">Password</label><br>
            <input id="password" name="password" type="password"
                   autocomplete="current-password" required>
        </p>
        @error('password')
            <p style="color:#b42318">{{ $message }}</p>
        @enderror

        <p><button class="btn" type="submit">Log in</button></p>
    </form>
        <p><a href="{{ route('password.forgot') }}">Forgot your password?</a></p>
    <p>New here? <a href="{{ route('register') }}">Join anonymously</a></p>
</div>
@endsection
@extends('layouts.app')

@section('title', 'Join')

@section('content')
<div class="card">
    <h1>Join {{ config('app.name') }} anonymously</h1>
    <p class="hint">You don't need your name or email. Other students will only ever see your alias.</p>

    <p style="margin-top:20px">Your alias:</p>
    <p class="alias">{{ $alias }}</p>
    <form method="POST" action="{{ route('register.alias') }}">
        @csrf
        <button type="submit" class="btn-link">Give me a different alias</button>
    </form>
    <p class="hint">Write your alias down. You'll use it to log in.</p>

    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        {{-- Lets password managers save the alias as the username. Ignored by the server. --}}
        <input type="text" name="username" value="{{ $alias }}" autocomplete="username" hidden readonly>

        <label for="password">Choose a password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required>
        <p class="hint">At least 10 characters, with letters and numbers.</p>
        @error('password') <p class="error">{{ $message }}</p> @enderror

        <label for="password_confirmation">Type it again</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <label style="font-weight:400">
            <input type="checkbox" name="accept_terms" value="1" @checked(old('accept_terms'))>
            I have read and accept the
            <a href="{{ route('terms') }}" target="_blank">terms of use</a> and
            <a href="{{ route('privacy') }}" target="_blank">privacy notice</a>.
        </label>
        @error('accept_terms') <p class="error">{{ $message }}</p> @enderror

        <p style="margin-top:24px"><button type="submit" class="btn">Create my account</button></p>
    </form>
</div>
@endsection
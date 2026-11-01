@extends('layouts.app')

@section('title', 'Join')

@section('content')
<div class="card">
    <h1>Join {{ config('app.name') }} anonymously</h1>
    <p class="hint">You don't need your name or email. Other students will only ever see your alias.</p>

    <p style="margin-top:20px">Your alias:</p>
    <div class="alias-box">
        <div class="alias-row">
            <span>{{ $alias }}</span>
            <button type="button" class="copy-btn" data-copy="{{ $alias }}" hidden>Copy</button>
        </div>
        <p class="hint">Write it down or copy it. You'll use it to log in.</p>
    </div>

    <form method="POST" action="{{ route('register.alias') }}">
        @csrf
        <button type="submit" class="btn-link">Give me a different alias</button>
    </form>

    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf
        {{-- Lets password managers save the alias as the username. Ignored by the server. --}}
        <input type="text" name="username" value="{{ $alias }}" autocomplete="username" hidden readonly>

        <label for="password">Choose a password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required
               aria-describedby="password-hint @error('password') password-error @enderror"
               @error('password') aria-invalid="true" @enderror>
        <p class="hint" id="password-hint">At least 10 characters, with letters and numbers.</p>
        @error('password')
            <p class="error" id="password-error">{{ $message }}</p>
        @enderror

        <label for="password_confirmation">Type it again</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <label class="check">
            <input type="checkbox" name="accept_terms" value="1" @checked(old('accept_terms'))
                   @error('accept_terms') aria-invalid="true" aria-describedby="accept_terms-error" @enderror>
            <span>
                I have read and accept the
                <a href="{{ route('terms') }}" target="_blank" rel="noopener">terms of use</a> and
                <a href="{{ route('privacy') }}" target="_blank" rel="noopener">privacy notice</a>.
            </span>
        </label>
        @error('accept_terms')
            <p class="error" id="accept_terms-error">{{ $message }}</p>
        @enderror

        <button type="submit" class="btn">Create my account</button>
    </form>
</div>
@endsection
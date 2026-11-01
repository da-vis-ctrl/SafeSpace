@extends('layouts.app')

@section('title', 'Change alias')

@section('content')
<a class="back" href="{{ route('settings.show') }}">&larr; Settings</a>

<div class="card">
    <h1>Change Your alias</h1>
    <p>Current alias: <strong>{{ $user->alias }}</strong></p>
    <p>Suggested new alias:</p>
    <div class="alias-box">{{ $suggestedAlias }}</div>

    <form method="POST" action="{{ route('settings.alias.suggest') }}">
        @csrf
        <button type="submit" class="btn-link">Suggest a different one</button>
    </form>

    <div class="notice">
        Your old posts and comments will show your new alias. Changing your alias does
        <strong>not</strong> hide which posts are yours.
    </div>

    <form method="POST" action="{{ route('settings.alias') }}" novalidate>
        @csrf
        @method('PUT')

        <label for="current_password">Current password</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
               @error('current_password', 'alias') aria-invalid="true" aria-describedby="current_password-error" @enderror>
        @error('current_password', 'alias')
            <p class="error" id="current_password-error">{{ $message }}</p>
        @enderror
        @error('alias', 'alias')
            <p class="error">{{ $message }}</p>
        @enderror

        <button class="btn" type="submit">Change my alias</button>
    </form>
</div>
@endsection
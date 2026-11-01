@extends('layouts.app')

@section('title', 'Delete my account')

@section('content')
<a class="back" href="{{ route('settings.show') }}">&larr; Settings</a>

<div class="card card-danger">
    <h1 style="color: var(--danger)">Delete my account</h1>

    @if ($user->hasRole(\App\Enums\Role::Student, \App\Enums\Role::PeerSupporter))
        <p>This permanently deletes your account and <strong>everything</strong> in it: mood check-ins,
           journal, posts, comments, reactions and counselling requests. <strong>It cannot be undone.</strong></p>
        <p>Want to keep a copy first? <a href="{{ route('settings.export.edit') }}">Download my data</a>.</p>

        <form method="POST" action="{{ route('settings.account.destroy') }}" novalidate>
            @csrf
            @method('DELETE')

            <label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
                   @error('current_password', 'delete') aria-invalid="true" aria-describedby="current_password-error" @enderror>
            @error('current_password', 'delete')
                <p class="error" id="current_password-error">{{ $message }}</p>
            @enderror

            <label for="confirm">Type DELETE to confirm</label>
            <input id="confirm" name="confirm" type="text" autocomplete="off" required
                   @error('confirm', 'delete') aria-invalid="true" aria-describedby="confirm-error" @enderror>
            @error('confirm', 'delete')
                <p class="error" id="confirm-error">{{ $message }}</p>
            @enderror

            <button class="btn btn-danger" type="submit">Delete my account forever</button>
        </form>
    @else
        <p>Staff accounts are closed by an administrator, so that your duties can be handed over first.</p>
    @endif
</div>
@endsection
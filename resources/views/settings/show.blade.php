@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<div class="card">
    <h1>Settings</h1>
    <p>Account type: {{ $user->role->label() }}</p>
    <ul class="toc" aria-label="Sections">
        <li><a href="#alias">Your alias</a></li>
        <li><a href="#password">Password</a></li>
        <li><a href="#codes">Recovery codes</a></li>
        <li><a href="#export">Download my data</a></li>
        <li><a href="#delete">Delete my account</a></li>
    </ul>
</div>

{{-- ALIAS --}}
<section class="card" id="alias" aria-labelledby="alias-title">
    <h2 id="alias-title">Your alias</h2>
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

        <label for="alias_current_password">Current password</label>
        <input id="alias_current_password" name="current_password" type="password" autocomplete="current-password" required
               @error('current_password', 'alias') aria-invalid="true" aria-describedby="alias_current_password-error" @enderror>
        @error('current_password', 'alias')
            <p class="error" id="alias_current_password-error">{{ $message }}</p>
        @enderror
        @error('alias', 'alias')
            <p class="error">{{ $message }}</p>
        @enderror

        <button class="btn" type="submit">Change my alias</button>
    </form>
</section>

{{-- PASSWORD --}}
<section class="card" id="password" aria-labelledby="password-title">
    <h2 id="password-title">Change password</h2>

    <form method="POST" action="{{ route('settings.password') }}" novalidate>
        @csrf
        @method('PUT')

        <label for="current_password">Current password</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
               @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
        @error('current_password')
            <p class="error" id="current_password-error">{{ $message }}</p>
        @enderror

        <label for="new_password">New password</label>
        <input id="new_password" name="password" type="password" autocomplete="new-password" required
               aria-describedby="new_password-hint @error('password') new_password-error @enderror"
               @error('password') aria-invalid="true" @enderror>
        <p class="hint" id="new_password-hint">At least 10 characters, with letters and numbers.</p>
        @error('password')
            <p class="error" id="new_password-error">{{ $message }}</p>
        @enderror

        <label for="password_confirmation">New password again</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <button class="btn" type="submit">Change password</button>
    </form>
</section>

{{-- RECOVERY CODES --}}
<section class="card" id="codes" aria-labelledby="codes-title">
    <h2 id="codes-title">Recovery codes</h2>
    <p>You have <strong>{{ $codesLeft }}</strong> unused recovery {{ \Illuminate\Support\Str::plural('code', $codesLeft) }}.</p>

    @if ($codesLeft <= 2)
        <div class="notice" role="status">
            You're running low. Create new codes so you can still get back in if you forget your password.
        </div>
    @endif

    <p>Creating new codes makes <strong>all</strong> your old codes stop working. You'll see the new ones once.</p>

    <form method="POST" action="{{ route('settings.recovery-codes') }}" novalidate>
        @csrf

        <label for="codes_current_password">Current password</label>
        <input id="codes_current_password" name="current_password" type="password" autocomplete="current-password" required
               @error('current_password', 'recoveryCodes') aria-invalid="true" aria-describedby="codes_current_password-error" @enderror>
        @error('current_password', 'recoveryCodes')
            <p class="error" id="codes_current_password-error">{{ $message }}</p>
        @enderror

        <button class="btn" type="submit">Create new recovery codes</button>
    </form>
</section>

{{-- EXPORT --}}
<section class="card" id="export" aria-labelledby="export-title">
    <h2 id="export-title">Download my data</h2>
    <p>Get a copy of everything {{ config('app.name') }} holds about your account, including your mood check-ins,
       journal, posts and counselling requests, as one file.</p>
    <div class="notice">The file includes your private journal. Save it somewhere only you can open.</div>

    <form method="POST" action="{{ route('settings.export') }}" novalidate>
        @csrf

        <label for="export_current_password">Current password</label>
        <input id="export_current_password" name="current_password" type="password" autocomplete="current-password" required
               @error('current_password', 'export') aria-invalid="true" aria-describedby="export_current_password-error" @enderror>
        @error('current_password', 'export')
            <p class="error" id="export_current_password-error">{{ $message }}</p>
        @enderror

        <button class="btn" type="submit">Download my data</button>
    </form>
</section>

{{-- DELETE --}}
<section class="card card-danger" id="delete" aria-labelledby="delete-title">
    <h2 id="delete-title">Delete my account</h2>

    @if ($user->hasRole(\App\Enums\Role::Student, \App\Enums\Role::PeerSupporter))
        <p>This permanently deletes your account and <strong>everything</strong> in it: mood check-ins,
           journal, posts, comments, reactions and counselling requests. <strong>It cannot be undone.</strong></p>
        <p>Want to keep a copy first? Use <a href="#export">Download my data</a>.</p>

        <form method="POST" action="{{ route('settings.account.destroy') }}" novalidate>
            @csrf
            @method('DELETE')

            <label for="delete_current_password">Current password</label>
            <input id="delete_current_password" name="current_password" type="password" autocomplete="current-password" required
                   @error('current_password', 'delete') aria-invalid="true" aria-describedby="delete_current_password-error" @enderror>
            @error('current_password', 'delete')
                <p class="error" id="delete_current_password-error">{{ $message }}</p>
            @enderror

            <label for="delete_confirm">Type DELETE to confirm</label>
            <input id="delete_confirm" name="confirm" type="text" autocomplete="off" required
                   @error('confirm', 'delete') aria-invalid="true" aria-describedby="delete_confirm-error" @enderror>
            @error('confirm', 'delete')
                <p class="error" id="delete_confirm-error">{{ $message }}</p>
            @enderror

            <button class="btn btn-danger" type="submit">Delete my account forever</button>
        </form>
    @else
        <p>Staff accounts are closed by an administrator, so that your duties can be handed over first.</p>
    @endif
</section>
@endsection
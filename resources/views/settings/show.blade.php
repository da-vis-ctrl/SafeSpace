@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<div class="card">
    <h1>Settings</h1>
    <p>Account type: {{ $user->role->label() }}</p>
</div>

<div class="card" style="margin-top:16px">
    <h2>Your alias</h2>
    <p>Current alias: <strong>{{ $user->alias }}</strong></p>
    <p>Suggested new alias:</p>
    <div style="border:2px solid var(--green); border-radius:8px; padding:10px; font-size:1.3rem; font-weight:bold; text-align:center">
        {{ $suggestedAlias }}
    </div>

    <form method="POST" action="{{ route('settings.alias.suggest') }}" style="margin-top:8px">
        @csrf
        <button type="submit" style="background:none; border:0; padding:0; color:var(--green); font:inherit; text-decoration:underline; cursor:pointer">Suggest a different one</button>
    </form>

    <div class="notice" style="margin-top:12px">
        Your old posts and comments will show your new alias. Changing your alias does
        <strong>not</strong> hide which posts are yours.
    </div>

    <form method="POST" action="{{ route('settings.alias') }}">
        @csrf
        @method('PUT')

        <p>
            <label for="alias_current_password">Current password</label><br>
            <input id="alias_current_password" name="current_password" type="password" autocomplete="current-password" required>
        </p>
        @error('current_password', 'alias')
            <p style="color:#b42318">{{ $message }}</p>
        @enderror
        @error('alias', 'alias')
            <p style="color:#b42318">{{ $message }}</p>
        @enderror

        <p><button class="btn" type="submit">Change my alias</button></p>
    </form>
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
<div class="card" style="margin-top:16px">
    <h2>Download my data</h2>
    <p>Get a copy of everything SafeSpace holds about your account, including your mood check-ins,
       journal, posts and counselling requests, as one file.</p>
    <div class="notice">The file includes your private journal. Save it somewhere only you can open.</div>

    <form method="POST" action="{{ route('settings.export') }}">
        @csrf

        <p>
            <label for="export_current_password">Current password</label><br>
            <input id="export_current_password" name="current_password" type="password" autocomplete="current-password" required>
        </p>
        @error('current_password', 'export')
            <p style="color:#b42318">{{ $message }}</p>
        @enderror

        <p><button class="btn" type="submit">Download my data</button></p>
    </form>
</div>
<div class="card" style="margin-top:16px; border-color:#b42318">
    <h2 style="color:#b42318">Delete my account</h2>

    @if ($user->hasRole(\App\Enums\Role::Student, \App\Enums\Role::PeerSupporter))
        <p>This permanently deletes your account and <strong>everything</strong> in it: mood check-ins,
           journal, posts, comments, reactions and counselling requests. <strong>It cannot be undone.</strong></p>
        <p>Want to keep a copy first? Use <strong>Download my data</strong> above.</p>

        <form method="POST" action="{{ route('settings.account.destroy') }}">
            @csrf
            @method('DELETE')

            <p>
                <label for="delete_current_password">Current password</label><br>
                <input id="delete_current_password" name="current_password" type="password" autocomplete="current-password" required>
            </p>
            @error('current_password', 'delete')
                <p style="color:#b42318">{{ $message }}</p>
            @enderror

            <p>
                <label for="delete_confirm">Type DELETE to confirm</label><br>
                <input id="delete_confirm" name="confirm" type="text" autocomplete="off" required>
            </p>
            @error('confirm', 'delete')
                <p style="color:#b42318">{{ $message }}</p>
            @enderror

            <p><button class="btn" type="submit" style="background:#b42318">Delete my account forever</button></p>
        </form>
    @else
        <p>Staff accounts are closed by an administrator, so that your duties can be handed over first.</p>
    @endif
</div>
@endsection
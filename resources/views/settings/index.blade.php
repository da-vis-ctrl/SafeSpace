@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<h1>Settings</h1>
<p class="muted">Signed in as <strong>{{ $user->alias }}</strong> · {{ $user->role?->label() }}</p>

<ul class="settings-list">
    <li>
        <a href="{{ route('settings.appearance.edit') }}">
            <span><span class="what">Appearance and language</span><span class="detail">{{ config('safespace.themes.' . $user->theme, 'Forest') }} theme · {{ config('safespace.color_modes.' . $user->color_mode, 'Match my device') }} · {{ config('safespace.locales.' . $user->locale, 'English') }}</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    <li>
        <a href="{{ route('settings.campus.edit') }}">
            <span><span class="what">My campus</span><span class="detail">{{ $user->campus?->name ?? 'Not chosen' }} · Never shown to other students</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    @if (\App\Support\StudentArea::allows($user) && config('safespace.emergency_contact.enabled'))
    <li>
        <a href="{{ route('settings.emergency.edit') }}">
            <span><span class="what">Emergency contact</span><span class="detail">{{ $user->emergencyContact ? 'Saved' : 'Optional' }} · Only counsellors, only for a serious alert, always recorded</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    @endif
    <li>
        <a href="{{ route('settings.alias.edit') }}">
            <span><span class="what">Change alias</span><span class="detail">Currently {{ $user->alias }}</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>  
    <li>
        <a href="{{ route('settings.password.edit') }}">
            <span><span class="what">Change password</span><span class="detail">Needs your current password</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    <li>
        <a href="{{ route('settings.recovery-codes.edit') }}">
            <span>
                <span class="what">Recovery codes</span>
                     <span class="detail">
                    @if ($codesLeft === 0)
                        None left · Create new ones so you can always get back in
                    @else
                        {{ $codesLeft }} unused {{ \Illuminate\Support\Str::plural('code', $codesLeft) }}@if ($codesLeft <= 2) · You're running low @endif
                    @endif
                </span> 
            </span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    <li>
        <a href="{{ route('settings.export.edit') }}">
            <span><span class="what">Download my data</span><span class="detail">A copy of everything we hold about you</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    @if (Route::has('settings.data-access'))
        <li>
            <a href="{{ route('settings.data-access') }}">
                <span><span class="what">Who has seen my data</span><span class="detail">Every staff action on your account or content</span></span>
                <span class="go" aria-hidden="true">&rsaquo;</span>
            </a>
        </li>
    @endif
    <li class="danger">
        <a href="{{ route('settings.delete') }}">
            <span><span class="what">Delete my account</span><span class="detail">Permanently remove your account and data</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
</ul>
@endsection
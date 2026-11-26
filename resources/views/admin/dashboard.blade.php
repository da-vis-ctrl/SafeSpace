@extends('layouts.app')

@section('title', 'Admin area')

@section('content')
<h1>Admin area</h1>
<p class="muted">Accounts and settings. Admins can't see journals, chats, individual mood check-ins or counselling conversations.</p>

<ul class="settings-list">
    <li>
        <a href="{{ route('admin.resources.index') }}">
            <span><span class="what">Help contacts and places</span><span class="detail">{{ $counts['unverified'] }} active {{ \Illuminate\Support\Str::plural('entry', $counts['unverified']) }} not yet confirmed by the counselling office</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    <li>
        <a href="{{ route('admin.campuses.index') }}">
            <span><span class="what">Campuses</span><span class="detail">{{ $counts['campuses'] }} campuses</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    <li>
        <a href="{{ route('events.manage') }}">
            <span><span class="what">Wellness events</span><span class="detail">Add and update events</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    <li>
        <a href="{{ route('admin.alerts') }}">
            <span><span class="what">Alert response</span><span class="detail">How quickly safety alerts are handled. No names, ever.</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    <li>
        <a href="{{ route('admin.reports') }}">
            <span><span class="what">Reports</span><span class="detail">Create a wellbeing and usage report. Print, save as PDF, or download the numbers.</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    @if (Route::has('admin.insights'))
        <li>
            <a href="{{ route('admin.insights') }}">
                <span><span class="what">Anonymous insights</span><span class="detail">Trends across campus. Groups smaller than 10 students are never shown.</span></span>
                <span class="go" aria-hidden="true">&rsaquo;</span>
            </a>
        </li>
    @endif
</ul>
<p class="hint" style="margin-top:16px">{{ $counts['accounts'] }} accounts in total.</p>
@endsection

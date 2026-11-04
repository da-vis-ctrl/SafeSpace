@php
    $pendingApplications = \App\Models\PeerApplication::where('status', 'pending')->count();
    $unverifiedProfiles = \App\Models\SupporterProfile::where('is_verified', false)->count();
    $pendingQuestions = \App\Models\CounsellorQuestion::where('status', 'pending')->count();
@endphp
<div class="section-head">
    <h2>Peer support</h2>
</div>
<ul class="settings-list">
    <li>
        <a href="{{ route('counsellor.applications') }}">
            <span><span class="what">Peer supporter applications</span><span class="detail">{{ $pendingApplications }} waiting for a decision</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    <li>
        <a href="{{ route('counsellor.profiles') }}">
            <span><span class="what">Supporter and mentor profiles</span><span class="detail">{{ $unverifiedProfiles }} to check before students can see them</span></span>
            <span class="go" aria-hidden="true">&rsaquo;</span>
        </a>
    </li>
    @if (Route::has('events.manage'))
        <li>
            <a href="{{ route('events.manage') }}">
                <span><span class="what">Wellness events</span><span class="detail">Add and update workshops, groups and activities</span></span>
                <span class="go" aria-hidden="true">&rsaquo;</span>
            </a>
        </li>
    @endif
    @if (Route::has('questions.answer.index'))
        <li>
            <a href="{{ route('questions.answer.index') }}">
                <span><span class="what">Ask a counsellor questions</span><span class="detail">{{ $pendingQuestions }} anonymous {{ \Illuminate\Support\Str::plural('question', $pendingQuestions) }} waiting for a public answer</span></span>
                <span class="go" aria-hidden="true">&rsaquo;</span>
            </a>
        </li>
    @endif
</ul>

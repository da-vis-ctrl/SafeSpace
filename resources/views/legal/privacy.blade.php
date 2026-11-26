@extends('layouts.app')

@section('title', 'Privacy centre')

@push('styles')
<style>
    .priv h2 { margin: 28px 0 6px; font-size: 1.2rem; }
    .priv table { width: 100%; border-collapse: collapse; font-size: .95rem; }
    .priv th, .priv td { text-align: left; padding: 8px 8px 8px 0; border-bottom: 1px solid var(--line); vertical-align: top; }
    .priv th { font-size: .85rem; color: var(--muted); }
</style>
@endpush

@section('content')
<div class="priv">
    <h1>Privacy centre</h1>
    <p class="muted" style="max-width:42rem">What SafeSpace keeps about you, who can see it, and what you can do about it, in plain words. This describes SafeSpace as it is built today.</p>

    <div class="card card-soft">
        <h2 style="margin-top:0">The short version</h2>
        <ul style="margin:0; padding-left:20px">
            <li>You use an <strong>alias</strong>. Other students never see your name.</li>
            <li>Your journal, mood notes and safety plan are <strong>encrypted and only you can read them</strong>.</li>
            <li>Moderators and admins <strong>cannot</strong> read your journal, mood notes or counselling chats.</li>
            <li>You can <strong>download</strong> everything we hold, or <strong>delete your account</strong>, at any time.</li>
            <li>You can see <strong>who has looked at your data</strong> under Settings.</li>
        </ul>
    </div>

    <h2>What we keep</h2>
    <table>
        <thead><tr><th scope="col">Information</th><th scope="col">How it is kept</th><th scope="col">Who can read it</th></tr></thead>
        <tbody>
            <tr><td>Your alias</td><td>Stored as it is</td><td>Everyone using SafeSpace</td></tr>
            <tr><td>Your password</td><td>Stored scrambled in a way that cannot be reversed</td><td>Nobody, not even us</td></tr>
            <tr><td>Your registration number</td><td>Kept only as a one-way code, used to stop duplicate accounts</td><td>Nobody can read the number</td></tr>
            <tr><td>Your email (only if you give one)</td><td>Encrypted</td><td>Nobody on staff by default</td></tr>
            <tr><td>Mood check-ins and notes</td><td>Notes encrypted</td><td>Only you</td></tr>
            <tr><td>Journal</td><td>Encrypted</td><td>Only you</td></tr>
            <tr><td>Safety plan and trusted person</td><td>Encrypted</td><td>Only you</td></tr>
            <tr><td>Posts and replies in rooms</td><td>Stored under your alias</td><td>Students, and moderators if reported</td></tr>
            <tr><td>Counselling requests, session notes and chats</td><td>Encrypted</td><td>You and your counsellor</td></tr>
            <tr><td>Peer chats</td><td>Encrypted, and deleted after {{ config('safespace.chat.retention_days') }} days</td><td>You and the person you chat with</td></tr>
            <tr><td>Emergency contact (optional)</td><td>Encrypted</td><td>Only a counsellor, only for a serious safety alert, and every look is recorded</td></tr>
            <tr><td>A phone number for one session</td><td>Encrypted, and deleted after the session</td><td>Only the counsellor you booked</td></tr>
            <tr><td>A record of who looked at your data</td><td>Kept so you can check it</td><td>You, under Settings</td></tr>
        </tbody>
    </table>

    <h2>Who can see what</h2>
    <table>
        <thead><tr><th scope="col">Role</th><th scope="col">Can see</th><th scope="col">Cannot see</th></tr></thead>
        <tbody>
            <tr><td>Other students and peer supporters</td><td>Your alias and what you post in rooms</td><td>Anything private, or who you are</td></tr>
            <tr><td>Counsellors</td><td>Requests and chats from students assigned to them, safety alerts, and an emergency contact only for a serious alert</td><td>Journals, mood notes, safety plans, or students who have not asked for them</td></tr>
            <tr><td>Moderators</td><td>Posts, messages and events that have been reported or sent for approval</td><td>Journals, mood notes, counselling, or who you are</td></tr>
            <tr><td>Admins</td><td>Settings, help entries, and anonymous totals</td><td>Any personal content, or who you are</td></tr>
        </tbody>
    </table>

    <h2>Safety alerts</h2>
    <p>SafeSpace checks posts, replies and counselling messages for words that may mean someone is in danger. This check is automatic and can be wrong, and it never diagnoses anyone. When it finds something serious, a <strong>counsellor</strong> is alerted and a person reviews it. Nothing is acted on by the computer alone.</p>

    <h2>Your choices</h2>
    <ul>
        <li><strong>See your data.</strong> Settings, then Download my data.</li>
        <li><strong>See who looked.</strong> Settings, then Who has seen my data.</li>
        <li><strong>Change your alias</strong> or hide anything private at any time.</li>
        <li><strong>Leave optional things out.</strong> The emergency contact and trusted person are always your choice.</li>
        <li><strong>Delete your account.</strong> Settings, then Delete my account. Your private data goes with it.</li>
    </ul>
    <p>These choices follow the rights set out in Kenya's Data Protection Act, 2019, including access to your data, correction and deletion. If you are not happy with how your data is handled, you can contact the <a href="https://www.odpc.go.ke" target="_blank" rel="noopener noreferrer">Office of the Data Protection Commissioner</a>.</p>

    <h2>Honest limits</h2>
    <ul>
        <li>SafeSpace is <strong>pseudonymous</strong>, not fully anonymous. If someone may be in danger, a counsellor may reach out, and the law can require us to act.</li>
        <li>If you book a video session on Google Meet or Microsoft Teams, your counsellor may see the name on your account there.</li>
        <li>SafeSpace is not an emergency service. See <a href="{{ route('help') }}">Get help now</a> if you are in danger.</li>
        <li>This is a student project. A data protection impact assessment was prepared for it, and a real service would also need review by a data protection officer.</li>
    </ul>
    <p class="muted"><a href="{{ route('terms') }}">Terms of use</a></p>
</div>
@endsection

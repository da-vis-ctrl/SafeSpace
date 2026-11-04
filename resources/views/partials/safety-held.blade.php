{{-- Shown right after something was flagged by the safety check. Kind, honest and with a way to get help. --}}
<div class="card card-soft" role="alert">
    <h2>Thank you for sharing. We want to make sure you're okay.</h2>
    @if ($delivered ?? false)
        <p>Your message was sent. Because of what it says, a counsellor has also been told so they can check you're okay.</p>
    @else
        <p>What you wrote has been passed to a counsellor, who will look at it soon. Until then it isn't shown to other students.</p>
    @endif
    <p><strong>If you are in danger or thinking about harming yourself, please get help now.</strong>
       You don't have to wait for a reply.</p>
    <a class="btn" href="{{ route('help') }}">Get help now</a>
    @if (Route::has('calm.index'))
        <a class="btn btn-ghost" href="{{ route('calm.index') }}">Try a calming exercise</a>
    @endif
</div>

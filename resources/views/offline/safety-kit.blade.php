<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2f6f62">
    <title>Safety kit · SafeSpace</title>
    <link rel="icon" href="/icons/safespace.svg" type="image/svg+xml">
    <style>
        @font-face { font-family: "Atkinson Hyperlegible"; src: url("/fonts/AtkinsonHyperlegible-Regular.woff2") format("woff2"); font-weight: 400; font-display: swap; }
        @font-face { font-family: "Atkinson Hyperlegible"; src: url("/fonts/AtkinsonHyperlegible-Bold.woff2") format("woff2"); font-weight: 700; font-display: swap; }
        :root { color-scheme: light dark; --bg: #f1f5f1; --ink: #18302a; --muted: #566a64; --green: #2f6f62; --soft: #eaf3f0; --surface: #fff; --line: #dce5df; --danger: #a12d2d; }
        @media (prefers-color-scheme: dark) { :root { --bg: #111b18; --ink: #e4eeea; --muted: #a2b5ae; --green: #7cc4b2; --soft: #1c332e; --surface: #17231f; --line: #2a3b36; --danger: #f08a8a; } }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 20px 16px 64px; font-family: "Atkinson Hyperlegible", system-ui, sans-serif; font-size: 1.06rem; line-height: 1.6; background: var(--bg); color: var(--ink); }
        main { max-width: 36rem; margin: 0 auto; display: grid; gap: 16px; }
        section { background: var(--surface); border: 1px solid var(--line); border-radius: 18px; padding: 22px; }
        h1 { font-size: 1.6rem; margin: 0 0 6px; } h2 { font-size: 1.15rem; margin: 0 0 8px; }
        p { margin: 0 0 10px; } .muted { color: var(--muted); }
        .urgent { border-color: var(--danger); }
        .orb-wrap { display: grid; place-items: center; background: var(--soft); border-radius: 14px; padding: 24px 12px; margin: 12px 0; }
        .orb { width: 96px; height: 96px; border-radius: 50%; background: var(--green); opacity: .85; transform: scale(.6); transition: transform 4s ease-in-out; }
        .orb.big { transform: scale(1); }
        .phase { font-weight: 700; font-size: 1.2rem; margin-top: 14px; min-height: 1.6em; }
        button, .btn { font: inherit; font-weight: 700; border: 0; border-radius: 999px; padding: 12px 22px; background: var(--green); color: var(--surface); cursor: pointer; text-decoration: none; display: inline-block; }
        .btn.alt { background: transparent; color: var(--green); border: 2px solid var(--green); }
        ol { padding-left: 22px; margin: 0; } li { margin-bottom: 6px; }
        .contact { border-top: 1px solid var(--line); padding: 12px 0; }
        .contact:first-of-type { border-top: 0; }
        .contact strong { display: block; font-size: 1.08rem; }
        @media (prefers-reduced-motion: reduce) { .orb { transition: none; } }
    </style>
</head>
<body>
<main>
    <section>
        <h1>Safety kit</h1>
        <p class="muted">For a hard moment. This page works without internet once you have opened it online one time.</p>
    </section>

    <section class="urgent" aria-labelledby="now">
        <h2 id="now">If you are in danger right now</h2>
        <p>Contact emergency services or go to the nearest hospital. SafeSpace is not an emergency service.</p>
    </section>

    @if ($contacts->isNotEmpty())
        <section aria-labelledby="call">
            <h2 id="call">People you can call</h2>
            @foreach ($contacts as $contact)
                <div class="contact">
                    <strong>{{ $contact->title }}</strong>
                    @if ($contact->opening_hours)<span class="muted">{{ $contact->opening_hours }}</span><br>@endif
                    @if ($contact->telHref())<a class="btn" style="margin-top:8px" href="{{ $contact->telHref() }}">Call {{ $contact->phone }}</a>@endif
                </div>
            @endforeach
        </section>
    @endif

    <section aria-labelledby="breathe">
        <h2 id="breathe">Slow your breathing</h2>
        <p class="muted" style="margin:0">Breathe in for 4, hold for 4, breathe out for 4, hold for 4. Do a few rounds.</p>
        <div class="orb-wrap" aria-live="polite">
            <div class="orb" id="orb"></div>
            <div class="phase" id="phase">Press start when you're ready</div>
        </div>
        <button type="button" id="go">Start</button>
    </section>

    <section aria-labelledby="ground">
        <h2 id="ground">Come back to now: 5, 4, 3, 2, 1</h2>
        <ol>
            <li>Name <strong>5</strong> things you can see.</li>
            <li>Name <strong>4</strong> things you can touch.</li>
            <li>Name <strong>3</strong> things you can hear.</li>
            <li>Name <strong>2</strong> things you can smell.</li>
            <li>Name <strong>1</strong> thing you can taste, or one kind thing about yourself.</li>
        </ol>
    </section>

    <section>
        <p style="margin:0"><a class="btn alt" href="/">Back to SafeSpace</a></p>
        <p class="muted" style="margin:12px 0 0; font-size:.88rem">Contacts last checked {{ $built->format('j M Y') }}.</p>
    </section>
</main>
<script>
(function () {
    var orb = document.getElementById('orb'), phase = document.getElementById('phase'), go = document.getElementById('go'), timer = null, step = 0;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var steps = [['Breathe in', true], ['Hold', true], ['Breathe out', false], ['Hold', false]];
    function tick() {
        var s = steps[step % 4];
        phase.textContent = s[0];
        if (!reduce) { orb.classList.toggle('big', s[1]); }
        step++;
    }
    go.addEventListener('click', function () {
        if (timer) { clearInterval(timer); timer = null; phase.textContent = 'Stopped. Press start when you want to go on.'; go.textContent = 'Start'; orb.classList.remove('big'); return; }
        step = 0; tick(); timer = setInterval(tick, 4000); go.textContent = 'Stop';
    });
})();
</script>
</body>
</html>

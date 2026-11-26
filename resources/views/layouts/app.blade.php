@php
    use App\Enums\Role;
    use Illuminate\Support\Facades\Route;

    $me = auth()->user();

    // Appearance: only known values are ever printed into the page.
    $theme = array_key_exists($me?->theme ?? '', config('safespace.themes')) ? $me->theme : 'forest';
    $mode = array_key_exists($me?->color_mode ?? '', config('safespace.color_modes')) ? $me->color_mode : 'auto';
    $textSize = array_key_exists($me?->text_size ?? '', config('safespace.text_sizes')) ? $me->text_size : 'normal';
    $reduceMotion = (bool) ($me?->reduce_motion);
    $highContrast = (bool) ($me?->high_contrast);

    // Main menu. Each item: [route name, label, who can see it]. Missing routes are skipped.
    $isStudentSide = $me && \App\Support\StudentArea::allows($me);
    $mainNav = collect([
        ['dashboard', __('Home'), (bool) $me],
        ['rooms.index', __('Rooms'), (bool) $me],
        ['chats.index', __('Chats'), (bool) $me && ($isStudentSide || $me->hasRole(Role::Counsellor))],
        ['supporters.index', __('Mentors'), (bool) $me],
        ['events.index', __('Events'), (bool) $me],
        ['counselling.index', __('Counselling'), $isStudentSide],
        ['counsellor.home', __('Counsellor area'), (bool) $me?->hasRole(Role::Counsellor)],
        ['moderation.home', __('Moderation'), (bool) $me?->hasRole(Role::Moderator)],
        ['admin.home', __('Admin'), (bool) $me?->hasRole(Role::Admin)],
    ])->filter(fn ($item) => $item[2] && Route::has($item[0]));

    $myTools = collect([
        ['mood.index', __('Mood check-in')],
        ['journal.index', __('Journal')],
        ['calm.index', __('Calm tools')],
        ['coping.index', __('Coping toolbox')],
        ['safety-plan.show', __('My safety plan')],
        ['programmes.index', __('Guided programmes')],
        ['peer.apply', __('Become a peer supporter')],
        ['academy.index', __('Peer academy')],
    ])->filter(fn ($item) => $isStudentSide && Route::has($item[0]));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme }}" data-mode="{{ $mode }}" data-text="{{ $textSize }}" data-motion="{{ $reduceMotion ? 'reduce' : 'full' }}" data-contrast="{{ $highContrast ? 'high' : 'normal' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2f6f62">
    <meta name="referrer" content="same-origin">
    <title>@yield('title', __('You are not alone')) · {{ config('app.name') }}</title>
    @if (Route::has('pwa.manifest'))
        <link rel="manifest" href="{{ route('pwa.manifest') }}">
        <link rel="icon" href="{{ asset('icons/safespace.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
        <meta name="apple-mobile-web-app-title" content="{{ config('safespace.pwa.short_name', config('app.name')) }}">
    @endif
    <style>
        /* ---- Colour themes. Each theme has a light and a dark version of its main colour. ---- */
        @font-face { font-family: "Atkinson Hyperlegible"; src: url("{{ asset('fonts/AtkinsonHyperlegible-Regular.woff2') }}") format("woff2"); font-weight: 400; font-style: normal; font-display: swap; }
        @font-face { font-family: "Atkinson Hyperlegible"; src: url("{{ asset('fonts/AtkinsonHyperlegible-Italic.woff2') }}") format("woff2"); font-weight: 400; font-style: italic; font-display: swap; }
        @font-face { font-family: "Atkinson Hyperlegible"; src: url("{{ asset('fonts/AtkinsonHyperlegible-Bold.woff2') }}") format("woff2"); font-weight: 700; font-style: normal; font-display: swap; }

        :root, [data-theme="forest"] { --p-l: #2f6f62; --pd-l: #24574d; --ps-l: #eaf3f0; --p-d: #7cc4b2; --pd-d: #a3d8ca; --ps-d: #1c332e; }
        [data-theme="ocean"]    { --p-l: #1f5f8b; --pd-l: #174a6d; --ps-l: #e7f0f7; --p-d: #82b8de; --pd-d: #a9cfea; --ps-d: #172a3a; }
        [data-theme="sunset"]   { --p-l: #a4462a; --pd-l: #843820; --ps-l: #fbeee8; --p-d: #f0a283; --pd-d: #f6bfa8; --ps-d: #3a221a; }
        [data-theme="lavender"] { --p-l: #5b4b8a; --pd-l: #47396f; --ps-l: #f0edf8; --p-d: #b6a8e3; --pd-d: #cfc5ee; --ps-d: #27223b; }

        :root {
            color-scheme: light;
            --green: var(--p-l); --green-dark: var(--pd-l); --green-soft: var(--ps-l); --on-primary: #fff;
            --ink: #18302a; --muted: #566a64; --bg: #f1f5f1; --surface: #fff; --line: #dce5df; --field: #93aaa2;
            --accent: #7a5ea8; --accent-soft: #efe9f7;
            --danger: #b42318; --danger-dark: #8f1c13; --danger-soft: #fdecea; --warn: #d9911f; --warn-soft: #fff4e2;
            --shadow: 0 1px 0 rgba(24, 48, 42, .04);
        }
        /* Dark mode: chosen in Settings, or "Match my device" when the device is in dark mode. */
        [data-mode="dark"] {
            color-scheme: dark;
            --green: var(--p-d); --green-dark: var(--pd-d); --green-soft: var(--ps-d); --on-primary: #0d1513;
            --ink: #e6eeeb; --muted: #a3b3ae; --bg: #0f1614; --surface: #17211e; --line: #2b3935; --field: #50645e;
            --danger: #ff8a80; --danger-dark: #ffb4ab; --danger-soft: #3a1714; --warn: #f2b84b; --warn-soft: #33270f;
            --accent: #c3aef0; --accent-soft: #2a2340;
            --shadow: none;
        }
        @media (prefers-color-scheme: dark) {
            [data-mode="auto"] {
                color-scheme: dark;
                --green: var(--p-d); --green-dark: var(--pd-d); --green-soft: var(--ps-d); --on-primary: #0d1513;
                --ink: #e6eeeb; --muted: #a3b3ae; --bg: #0f1614; --surface: #17211e; --line: #2b3935; --field: #50645e;
                --danger: #ff8a80; --danger-dark: #ffb4ab; --danger-soft: #3a1714; --warn: #f2b84b; --warn-soft: #33270f;
                --accent: #c3aef0; --accent-soft: #2a2340;
                --shadow: none;
            }
        }

        /* ---- Comfort settings (Settings > Appearance) ---- */
        html[data-text="large"] { font-size: 112.5%; }
        html[data-text="larger"] { font-size: 125%; }
        html[data-motion="reduce"] *, html[data-motion="reduce"] *::before, html[data-motion="reduce"] *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; }
        [data-contrast="high"] { --ink: #000; --muted: #2b2b2b; --bg: #fff; --surface: #fff; --line: #4a4a4a; --field: #2b2b2b; --green: var(--pd-l); --green-dark: #0f2a24; }
        [data-contrast="high"][data-mode="dark"] { --ink: #fff; --muted: #e6e6e6; --bg: #000; --surface: #0b0b0b; --line: #bdbdbd; --field: #e6e6e6; --green: var(--pd-d); --green-dark: #fff; }
        @media (prefers-color-scheme: dark) {
            [data-contrast="high"][data-mode="auto"] { --ink: #fff; --muted: #e6e6e6; --bg: #000; --surface: #0b0b0b; --line: #bdbdbd; --field: #e6e6e6; --green: var(--pd-d); --green-dark: #fff; }
        }
        [data-contrast="high"] a { text-decoration: underline; }
        [data-contrast="high"] :focus-visible { outline: 4px solid #f2b84b; outline-offset: 3px; }
        [data-contrast="high"] .card, [data-contrast="high"] input, [data-contrast="high"] select, [data-contrast="high"] textarea { border-width: 2px; border-color: var(--field); }

        /* A thin woven-style band under the header, in the theme's own colours. */
        .pattern-band { height: 8px; background:
            linear-gradient(135deg, var(--green) 25%, transparent 25%) -8px 0 / 16px 16px,
            linear-gradient(225deg, var(--green) 25%, transparent 25%) -8px 0 / 16px 16px,
            linear-gradient(315deg, var(--accent) 25%, transparent 25%) 0 0 / 16px 16px,
            linear-gradient(45deg, var(--accent) 25%, var(--bg) 25%) 0 0 / 16px 16px; }
        @media print { .pattern-band { display: none; } }

        * { box-sizing: border-box; }
        [hidden] { display: none !important; }
        body { font-family: "Atkinson Hyperlegible", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: 1.0625rem; margin: 0; background: var(--bg); color: var(--ink); line-height: 1.6; -webkit-font-smoothing: antialiased; }
        button, input, select, textarea { font-family: inherit; }
        body.drawer-open { overflow: hidden; }
        a { color: var(--green); }
        a:hover { color: var(--green-dark); }
        :focus-visible { outline: 3px solid #f2b84b; outline-offset: 2px; }
        .muted { color: var(--muted); font-size: .9rem; }

        .skip { position: absolute; left: -9999px; }
        .skip:focus { left: 12px; top: 8px; background: var(--surface); padding: 8px 12px; border-radius: 6px; z-index: 40; }

        header { background: var(--surface); border-bottom: 1px solid var(--line); }
        .bar { max-width: 760px; margin: 0 auto; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .brand { font-weight: 700; color: var(--green); text-decoration: none; font-size: 1.2rem; display: inline-flex; align-items: center; gap: 8px; }
        .brand-mark { width: 26px; height: 26px; border-radius: 8px; background: var(--green); display: inline-flex; align-items: center; justify-content: center; }
        .brand-mark svg { width: 16px; height: 16px; fill: var(--on-primary); }
        .top-nav { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .top-nav form { display: inline; margin: 0; }
        .help-link { color: var(--danger); font-weight: 600; }
        .help-link:hover { color: var(--danger-dark); }

        /* Main menu tabs under the header (logged-in users) */
        .tabs { max-width: 760px; margin: 0 auto; padding: 0 12px; display: flex; gap: 4px; overflow-x: auto; scrollbar-width: none; }
        .tabs::-webkit-scrollbar { display: none; }
        .tabs a { flex: none; padding: 10px 12px; text-decoration: none; color: var(--muted); font-weight: 500; border-bottom: 3px solid transparent; }
        .tabs a:hover { color: var(--ink); }
        .tabs a[aria-current="page"] { color: var(--green); border-bottom-color: var(--green); }

        /* Profile button and side drawer */
        .profile-btn { display: inline-flex; align-items: center; gap: 8px; background: var(--green-soft); border: 1px solid var(--line); border-radius: 999px; padding: 4px 14px 4px 4px; font: inherit; color: var(--ink); cursor: pointer; }
        .avatar { width: 32px; height: 32px; border-radius: 50%; background: var(--green); color: var(--on-primary); display: inline-flex; align-items: center; justify-content: center; font-weight: 700; flex: none; }
        .avatar-sm { width: 28px; height: 28px; font-size: .85rem; }
        .overlay { position: fixed; inset: 0; background: rgba(15, 25, 23, .45); z-index: 20; }
        .drawer { position: fixed; top: 0; right: 0; height: 100%; width: min(320px, 88vw); background: var(--surface); z-index: 30; box-shadow: -4px 0 20px rgba(0, 0, 0, .18); display: flex; flex-direction: column; padding: 16px; overflow-y: auto; }
        .drawer[hidden], .overlay[hidden] { display: none; }
        .drawer-head { display: flex; align-items: center; gap: 12px; padding-bottom: 12px; border-bottom: 1px solid var(--line); }
        .drawer-close { margin-left: auto; background: none; border: 0; font-size: 1.6rem; line-height: 1; cursor: pointer; color: var(--muted); padding: 4px 8px; }
        .menu, .submenu { list-style: none; margin: 0; padding: 0; }
        .menu { margin-top: 8px; }
        .menu-label { margin: 16px 8px 2px; font-size: .85rem; font-weight: 700; color: var(--muted); }
        .menu a { display: block; padding: 10px 8px; border-radius: 6px; text-decoration: none; color: var(--ink); }
        .menu a:hover, .menu a[aria-current="page"] { background: var(--green-soft); }
        .menu-row { display: flex; align-items: center; }
        .menu-row a { flex: 1; }
        .chev { background: none; border: 0; cursor: pointer; font-size: 1rem; padding: 10px 12px; color: var(--muted); transition: transform .15s; min-width: 44px; min-height: 44px; }
        .chev[aria-expanded="true"] { transform: rotate(180deg); }
        .submenu a { padding-left: 24px; font-size: .95rem; color: var(--muted); }
        .drawer-foot { margin-top: auto; padding-top: 12px; border-top: 1px solid var(--line); }
        @media (prefers-reduced-motion: no-preference) {
            .drawer { animation: slide-in .18s ease-out; }
            @keyframes slide-in { from { transform: translateX(100%); } to { transform: none; } }
            .status { animation: rise .3s ease-out; }
            @keyframes rise { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
        }

        main { max-width: 760px; margin: 0 auto; padding: 28px 20px; }
        h1 { color: var(--ink); margin: 0 0 8px; font-size: 2rem; line-height: 1.15; letter-spacing: -.015em; }
        h2 { margin: 0 0 8px; font-size: 1.3rem; line-height: 1.25; letter-spacing: -.01em; }
        h3 { margin: 0 0 6px; font-size: 1.1rem; line-height: 1.3; }
        p { max-width: 68ch; }
        .card { background: var(--surface); border: 1px solid var(--line); border-radius: 16px; padding: 24px; box-shadow: var(--shadow); }
        .card + .card, .card + .settings-list, .settings-list + .card { margin-top: 16px; }
        .card-danger { border-color: var(--danger); }
        .card-danger h2 { color: var(--danger); }
        .card-soft { background: var(--green-soft); border-color: transparent; box-shadow: none; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 16px; }
        .grid-2 .card { margin-top: 0; }
        .row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .spread { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }

        label { display: block; font-weight: 500; margin-top: 16px; }
        .check { display: flex; gap: 10px; align-items: flex-start; font-weight: 400; }
        .check input { margin-top: 5px; }
        input[type=text], input[type=password], input[type=number], input[type=datetime-local], input[type=url], input[type=search], textarea, select {
            width: 100%; padding: 10px 12px; border: 1px solid var(--field); border-radius: 8px;
            font: inherit; margin-top: 4px; background: var(--surface); color: var(--ink);
        }
        [aria-invalid="true"] { border-color: var(--danger); box-shadow: 0 0 0 1px var(--danger); }

        /* Show/Hide password (added by script) */
        .pw-wrap { position: relative; }
        .pw-wrap input { padding-right: 72px; }
        .pw-toggle { position: absolute; right: 6px; top: calc(50% + 2px); transform: translateY(-50%); background: none; border: 0; color: var(--green); font: inherit; font-size: .9rem; font-weight: 600; cursor: pointer; padding: 6px 8px; }

        .btn { display: inline-block; background: var(--green); color: var(--on-primary); border: 0; border-radius: 8px; padding: 10px 18px; font: inherit; font-weight: 500; cursor: pointer; text-decoration: none; margin-top: 16px; }
        .btn:hover { background: var(--green-dark); color: var(--on-primary); }
        .btn-sm { padding: 6px 12px; font-size: .9rem; margin-top: 0; }
        .btn-outline { background: var(--surface); color: var(--green); border: 1px solid var(--green); margin-top: 0; width: 100%; }
        .btn-outline:hover { background: var(--green-soft); color: var(--green-dark); }
        .btn-ghost { background: transparent; color: var(--green); border: 1px solid var(--line); }
        .btn-ghost:hover { background: var(--green-soft); color: var(--green-dark); }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-danger:hover { background: var(--danger-dark); color: #fff; }
        .btn-link { background: none; border: 0; padding: 0; color: var(--green); text-decoration: underline; cursor: pointer; font: inherit; }
        .btn-link.danger { color: var(--danger); }
        .inline-form { display: inline; margin: 0; }
        .copy-btn { background: var(--surface); border: 1px solid var(--green); color: var(--green); border-radius: 6px; padding: 4px 12px; font: inherit; font-size: .9rem; font-weight: 500; cursor: pointer; }
        .copy-btn:hover { background: var(--green-soft); }

        .badge { display: inline-block; padding: 1px 10px; border-radius: 999px; background: var(--green-soft); color: var(--green-dark); font-size: .8rem; font-weight: 700; vertical-align: middle; }
        .badge-accent { background: var(--accent-soft); color: var(--accent); }
        .badge-warn { background: var(--warn-soft); color: var(--ink); }
        .badge-danger { background: var(--danger-soft); color: var(--danger); }
        .badge-plain { background: var(--bg); color: var(--muted); border: 1px solid var(--line); }

        .error { color: var(--danger); font-size: .92rem; margin: 6px 0 0; }
        .hint { color: var(--muted); font-size: .92rem; margin: 4px 0 0; }
        .alias { font-size: 1.6rem; font-weight: 700; color: var(--green); margin: 4px 0; }
        .alias-box { border: 2px solid var(--green); background: var(--green-soft); border-radius: 8px; padding: 12px; font-size: 1.4rem; font-weight: 700; text-align: center; margin: 8px 0; }
        .alias-row { display: flex; align-items: center; justify-content: center; gap: 12px; flex-wrap: wrap; }
        .alias-box .hint { font-size: .9rem; font-weight: 400; margin-top: 6px; }
        .codes { list-style: none; padding: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; font-family: ui-monospace, Consolas, monospace; font-size: 1.15rem; }
        .codes li { background: var(--bg); border: 1px solid var(--line); border-radius: 6px; padding: 8px 12px; }
        .contacts { list-style: none; padding: 0; margin: 0; }
        .contacts li { border: 1px solid var(--line); border-radius: 8px; padding: 12px 14px; }
        .contacts li + li { margin-top: 8px; }

        .back { display: inline-block; margin-bottom: 12px; }
        .settings-list { list-style: none; margin: 16px 0 0; padding: 0; background: var(--surface); border: 1px solid var(--line); border-radius: 12px; overflow: hidden; box-shadow: var(--shadow); }
        .settings-list li + li { border-top: 1px solid var(--line); }
        .settings-list a { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; text-decoration: none; color: var(--ink); }
        .settings-list a:hover { background: var(--green-soft); }
        .settings-list .what { display: block; font-weight: 600; }
        .settings-list .detail { display: block; color: var(--muted); font-size: .9rem; }
        .settings-list .go { color: var(--muted); font-size: 1.4rem; line-height: 1; }
        .settings-list .danger .what { color: var(--danger); }

        /* Conversation-style lists: posts, replies, chat messages */
        .feed { list-style: none; margin: 16px 0 0; padding: 0; display: grid; gap: 12px; }
        .feed > li { background: var(--surface); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; box-shadow: var(--shadow); }
        .feed a.stretch { text-decoration: none; color: inherit; display: block; }
        .feed a.stretch:hover h3 { color: var(--green); }
        .meta { display: flex; align-items: center; gap: 6px 12px; flex-wrap: wrap; color: var(--muted); font-size: .9rem; }
        .text { white-space: pre-line; overflow-wrap: anywhere; }
        .pager { display: flex; justify-content: space-between; margin-top: 16px; }

        /* Rooms: each room has its own hue (--room-h) so rooms are easy to tell apart. */
        .room-tile { flex: none; width: 46px; height: 46px; border-radius: 14px; display: inline-flex; align-items: center; justify-content: center; background: hsl(var(--room-h, 160) 55% 93%); color: hsl(var(--room-h, 160) 55% 30%); }
        .room-tile svg { width: 24px; height: 24px; }
        .room-tile.lg { width: 60px; height: 60px; border-radius: 18px; }
        .room-tile.lg svg { width: 30px; height: 30px; }
        .room-tile.sm { width: 26px; height: 26px; border-radius: 8px; }
        .room-tile.sm svg { width: 15px; height: 15px; }
        [data-mode="dark"] .room-tile { background: hsl(var(--room-h, 160) 30% 20%); color: hsl(var(--room-h, 160) 65% 78%); }
        @media (prefers-color-scheme: dark) { [data-mode="auto"] .room-tile { background: hsl(var(--room-h, 160) 30% 20%); color: hsl(var(--room-h, 160) 65% 78%); } }

        /* A list of threads on one surface, separated by hairlines rather than boxed one by one. */
        .threads { list-style: none; margin: 16px 0 0; padding: 0; background: var(--surface); border: 1px solid var(--line); border-radius: 16px; overflow: hidden; }
        .threads > li + li { border-top: 1px solid var(--line); }
        .threads a.thread { display: block; padding: 18px 22px; text-decoration: none; color: var(--ink); }
        .threads a.thread:hover { background: var(--green-soft); }
        .threads a.thread:hover h3 { color: var(--green-dark); }
        .thread .excerpt { color: var(--muted); margin: 4px 0 10px; }
        .count-icon { display: inline-flex; align-items: center; gap: 5px; }
        .count-icon svg { width: 16px; height: 16px; }

        /* Replies hang off a thread line, like a conversation. */
        .replies { list-style: none; margin: 4px 0 0; padding: 0; }
        .replies > li { position: relative; padding: 14px 0 14px 46px; }
        .replies > li::before { content: ""; position: absolute; left: 13px; top: 0; bottom: 0; width: 2px; background: var(--line); }
        .replies > li:first-child::before { top: 22px; }
        .replies > li:last-child::before { bottom: calc(100% - 22px); }
        .replies > li .avatar { position: absolute; left: 0; top: 10px; }
        .replies > li:target { background: linear-gradient(90deg, transparent 40px, var(--green-soft) 40px); border-radius: 10px; }

        /* People: supporters and mentors get a jacaranda mark so they read differently from rooms. */
        .person { display: inline-flex; align-items: center; gap: 12px; }
        .person-mark { flex: none; width: 48px; height: 48px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; background: var(--accent-soft); color: var(--accent); font-weight: 700; font-size: 1.2rem; box-shadow: inset 0 0 0 2px var(--accent); }
        .person-mark.lg { width: 72px; height: 72px; font-size: 1.8rem; }
        .person-name { display: block; font-weight: 700; color: var(--ink); line-height: 1.2; }
        .person-kind { display: block; font-size: .9rem; color: var(--accent); font-weight: 700; }
        .verified { display: inline-flex; align-items: center; gap: 5px; color: var(--green); font-size: .88rem; font-weight: 700; }
        .verified svg { width: 16px; height: 16px; }
        .chips { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; padding: 0; list-style: none; }
        .chips li { padding: 3px 10px; border-radius: 999px; background: var(--bg); border: 1px solid var(--line); font-size: .85rem; }

        /* Chat bubbles */
        .bubbles { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
        .bubble { max-width: 80%; padding: 10px 14px; border-radius: 18px; background: var(--bg); }
        .bubble.mine { margin-left: auto; background: var(--green-soft); border-bottom-right-radius: 6px; }
        .bubble.theirs { border-bottom-left-radius: 6px; }
        .bubble .who { font-size: .8rem; color: var(--muted); margin-bottom: 2px; }
        .bubble-flag { margin-top: 6px; font-size: .85rem; color: var(--danger); }
        .day { text-align: center; color: var(--muted); font-size: .82rem; margin: 10px 0 2px; }

        /* Supportive reactions */
        .reaction { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; border: 1px solid var(--line); background: var(--surface); color: var(--ink); font: inherit; font-size: .9rem; cursor: pointer; }
        button.reaction:hover { border-color: var(--green); }
        .reaction svg { width: 17px; height: 17px; color: var(--green); }
        .reaction strong { font-weight: 700; }
        .reaction.on { background: var(--green-soft); border-color: var(--green); }
        .reaction.on svg { fill: var(--green); }

        .notice { background: var(--warn-soft); border-left: 4px solid var(--warn); padding: 12px 16px; border-radius: 6px; font-size: .95rem; margin-top: 12px; }
        .status { background: var(--green-soft); border-left: 4px solid var(--green); padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
        .danger-box { background: var(--danger-soft); border-left: 4px solid var(--danger); padding: 12px 16px; border-radius: 6px; }

        footer { max-width: 760px; margin: 0 auto; padding: 8px 20px 96px; }
        .lang-switch { display: flex; justify-content: center; gap: 6px; margin-top: 14px; font-size: .95rem; }
        .lang-switch a, .lang-switch span { padding: 6px 12px; border-radius: 999px; }
        .lang-switch span { background: var(--green-soft); color: var(--green-dark); font-weight: 700; }
        .lang-note { text-align: center; color: var(--muted); font-size: .9rem; margin: 10px 0 0; }

        /* Quick exit: always visible, one tap leaves the page. */
        .quick-exit { position: fixed; left: 16px; bottom: 16px; z-index: 50; display: inline-flex; align-items: center; gap: 6px; background: var(--danger); color: #fff; border: 0; border-radius: 999px; padding: 10px 16px; font: inherit; font-weight: 700; text-decoration: none; box-shadow: 0 4px 14px rgba(0, 0, 0, .25); }
        .quick-exit:hover, .quick-exit:focus { color: #fff; background: var(--danger-dark); }
        [data-mode="dark"] .quick-exit, [data-mode="dark"] .quick-exit:hover { color: #1a0d0b; }

        @media (max-width: 560px) {
            .grid-2 { grid-template-columns: 1fr; }
        }
        @media (max-width: 480px) {
            main { padding: 20px 14px; }
            .card { padding: 18px; }
            .codes { grid-template-columns: 1fr; }

            /* Keep the header on one row on phones */
            .bar { flex-wrap: nowrap; padding: 10px 14px; }
            .brand { font-size: 1.1rem; }
            .top-nav { flex-wrap: nowrap; gap: 12px; }
            .profile-label { display: none; }        /* show only the avatar circle */
            .profile-btn { padding: 2px; }
            .avatar { width: 36px; height: 36px; }    /* bigger, easier to tap */
            /* On phones: a small round button in the corner, so it never covers what you're typing. */
            .quick-exit { left: auto; right: 12px; bottom: 12px; width: 48px; height: 48px; padding: 0; justify-content: center; }
            .quick-exit .qe-label { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
            .quick-exit span[aria-hidden] { font-size: 1.2rem; }
        }
       </style>
    @stack('styles')
</head>
<body>
    <a class="skip" href="#main">{{ __('Skip to main content') }}</a>

    <header>
        <div class="bar">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.3 3 4.5 6.8 4.5c2.2 0 3.7 1.2 5.2 3 1.5-1.8 3-3 5.2-3 3.8 0 5.9 3.8 4.4 7.3C19.5 16.4 12 21 12 21z"/></svg></span>
                {{ config('app.name') }}
            </a>
            <div class="top-nav">
                <a class="help-link" href="{{ route('help') }}">{{ __('Get help now') }}</a>
                @auth
                    <button type="button" class="profile-btn" id="profile-toggle" aria-label="My profile" aria-expanded="false" aria-controls="profile-menu">
                        <span class="avatar" aria-hidden="true">{{ strtoupper(substr($me->alias, 0, 1)) }}</span>
                        <span class="profile-label">My profile</span>
                    </button>
                    <noscript>
                        <a href="{{ route('settings.show') }}">{{ __('Settings') }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn-link">{{ __('Log out') }}</button>
                        </form>
                    </noscript>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                    <a href="{{ route('register') }}">Join</a>
                @endauth
            </div>
        </div>

        @if ($mainNav->isNotEmpty())
            <nav class="tabs" aria-label="{{ __('Main') }}">
                @foreach ($mainNav as [$name, $label])
                    @php $prefix = \Illuminate\Support\Str::before($name, '.'); @endphp
                    <a href="{{ route($name) }}" @if (request()->routeIs($name) || ($prefix !== $name && request()->routeIs($prefix . '.*'))) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        @endif
    </header>
    <div class="pattern-band" aria-hidden="true"></div>

    @auth
        @php $onSettings = request()->routeIs('settings.*'); @endphp
        <div class="overlay" id="profile-overlay" hidden></div>
        <aside class="drawer" id="profile-menu" aria-label="Profile menu" hidden>
            <div class="drawer-head">
                <span class="avatar" aria-hidden="true">{{ strtoupper(substr($me->alias, 0, 1)) }}</span>
                <div>
                    <strong>{{ $me->alias }}</strong>
                    <div class="muted">{{ $me->role?->label() }}</div>
                </div>
                <button type="button" class="drawer-close" data-close aria-label="Close menu">&times;</button>
            </div>

            <nav aria-label="Profile">
                <ul class="menu">
                    <li><a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>{{ __('Dashboard') }}</a></li>

                    @if ($myTools->isNotEmpty())
                        <li class="menu-label">{{ __('Just for me') }}</li>
                        @foreach ($myTools as [$name, $label])
                            <li><a href="{{ route($name) }}" @if (request()->routeIs($name)) aria-current="page" @endif>{{ $label }}</a></li>
                        @endforeach
                    @endif

                    @if ($me->hasRole(Role::Counsellor, Role::Moderator, Role::Admin))
                        <li class="menu-label">{{ __('Staff') }}</li>
                    @endif
                    @if ($me->hasRole(Role::Counsellor))
                        <li><a href="{{ route('counsellor.home') }}">Counsellor area</a></li>
                    @endif
                    @if ($me->hasRole(Role::Moderator))
                        <li><a href="{{ route('moderation.home') }}">Moderation area</a></li>
                    @endif
                    @if ($me->hasRole(Role::Admin))
                        <li><a href="{{ route('admin.home') }}">Admin area</a></li>
                    @endif
                    @if ($me->hasRole(Role::PeerSupporter, Role::Counsellor) && Route::has('supporter-profile.edit'))
                        <li><a href="{{ route('supporter-profile.edit') }}">{{ __('My supporter profile') }}</a></li>
                    @endif

                    <li class="menu-label">{{ __('Account') }}</li>
                    <li>
                        <div class="menu-row">
                            <a href="{{ route('settings.show') }}" @if ($onSettings) aria-current="page" @endif>{{ __('Settings') }}</a>
                            <button type="button" class="chev" data-expand aria-controls="settings-sub"
                                    aria-expanded="{{ $onSettings ? 'true' : 'false' }}" aria-label="Show settings options">&#9662;</button>
                        </div>
                        <ul class="submenu" id="settings-sub" @unless ($onSettings) hidden @endunless>
                            @if (Route::has('settings.appearance.edit'))
                                <li><a href="{{ route('settings.appearance.edit') }}">{{ __('Appearance and language') }}</a></li>
                            @endif
                            <li><a href="{{ route('settings.alias.edit') }}">Change alias</a></li>
                            <li><a href="{{ route('settings.password.edit') }}">Password</a></li>
                            <li><a href="{{ route('settings.recovery-codes.edit') }}">Recovery codes</a></li>
                            <li><a href="{{ route('settings.export.edit') }}">Download my data</a></li>
                            @if (Route::has('settings.data-access'))
                                <li><a href="{{ route('settings.data-access') }}">{{ __('Who has seen my data') }}</a></li>
                            @endif
                            <li><a href="{{ route('settings.delete') }}">Delete my account</a></li>
                        </ul>
                    </li>

                    <li><a href="{{ route('help') }}">{{ __('Get help now') }}</a></li>
                </ul>
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="drawer-foot">
                @csrf
                <button type="submit" class="btn btn-outline">{{ __('Log out') }}</button>
            </form>
        </aside>
    @endauth

    <main id="main">
        @if (session('status'))
            <div class="status" role="status">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>

    {{-- Always visible on every page (CS-04) --}}
    <footer>
        <div class="notice" role="note">
            <strong>{{ config('app.name') }} is not an emergency service.</strong>
            If you are in immediate danger or thinking about harming yourself, please contact emergency help right away.
            Helplines and nearby clinics are listed on the help page.
            <a href="{{ route('help') }}">Get help now</a>
        </div>

        @guest
            @if (Route::has('language.switch') && count(config('safespace.locales')) > 1)
                <nav class="lang-switch" aria-label="{{ __('Language') }}">
                    @foreach (config('safespace.locales') as $code => $name)
                        @if ($code === app()->getLocale())
                            <span aria-current="true" lang="{{ $code }}">{{ $name }}</span>
                        @else
                            <a href="{{ route('language.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}">{{ $name }}</a>
                        @endif
                    @endforeach
                </nav>
            @endif
        @endguest
        @if (app()->getLocale() === 'sw')
            <p class="lang-note">{{ __('The Kiswahili translation is new and is still being checked.') }}</p>
        @endif
    </footer>

    {{-- Quick exit: works without JavaScript too (it is a normal link). --}}
    <a class="quick-exit" id="quick-exit" href="{{ config('safespace.quick_exit_url') }}" rel="noreferrer"
       title="{{ __('Leave this page quickly. You can also press Esc twice.') }}">
        <span aria-hidden="true">&#10005;</span> <span class="qe-label">{{ __('Quick exit') }}</span>
    </a>

    <script>
        // Quick exit: hide the page at once and replace it in the tab's history, so Back doesn't return here.
        (function () {
            var exit = document.getElementById('quick-exit');
            var url = exit.getAttribute('href');
            function leave(e) {
                if (e) e.preventDefault();
                document.title = 'Weather';
                document.body.innerHTML = '';
                window.location.replace(url);
            }
            exit.addEventListener('click', leave);
            var lastEscape = 0;
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') return;
                var drawer = document.getElementById('profile-menu');
                if (drawer && !drawer.hidden) return; // the first Esc closes the menu instead
                var now = Date.now();
                if (now - lastEscape < 800) leave();
                lastEscape = now;
            });
        })();

        // Profile drawer: open/close, Esc key, click outside, and the Settings drop-down.
        (function () {
            var toggle = document.getElementById('profile-toggle');
            var drawer = document.getElementById('profile-menu');
            var overlay = document.getElementById('profile-overlay');
            if (!toggle || !drawer) return; // guests have no drawer

            function openDrawer() {
                drawer.hidden = false;
                overlay.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
                document.body.classList.add('drawer-open');
                drawer.querySelector('[data-close]').focus();
            }
            function closeDrawer() {
                drawer.hidden = true;
                overlay.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('drawer-open');
                toggle.focus();
            }

            toggle.addEventListener('click', function () {
                drawer.hidden ? openDrawer() : closeDrawer();
            });
            overlay.addEventListener('click', closeDrawer);
            drawer.querySelector('[data-close]').addEventListener('click', closeDrawer);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !drawer.hidden) closeDrawer();
            });

            drawer.querySelectorAll('[data-expand]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var list = document.getElementById(button.getAttribute('aria-controls'));
                    var isOpen = button.getAttribute('aria-expanded') === 'true';
                    button.setAttribute('aria-expanded', String(!isOpen));
                    list.hidden = isOpen;
                });
            });
        })();

        // Show/Hide on every password box, and Copy buttons.
        // Created by script, so without JavaScript they simply don't appear.
        (function () {
            document.querySelectorAll('input[type="password"]').forEach(function (input) {
                var wrap = document.createElement('div');
                wrap.className = 'pw-wrap';
                input.parentNode.insertBefore(wrap, input);
                wrap.appendChild(input);

                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'pw-toggle';
                button.textContent = 'Show';
                button.setAttribute('aria-label', 'Show password');
                button.setAttribute('aria-pressed', 'false');
                button.addEventListener('click', function () {
                    var showing = input.type === 'text';
                    input.type = showing ? 'password' : 'text';
                    button.textContent = showing ? 'Show' : 'Hide';
                    button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
                    button.setAttribute('aria-pressed', String(!showing));
                });
                wrap.appendChild(button);
            });

            function fallbackCopy(text) {
                // Older method that also works on plain http:// sites like safespace.test
                var area = document.createElement('textarea');
                area.value = text;
                area.setAttribute('readonly', '');
                area.style.position = 'absolute';
                area.style.left = '-9999px';
                document.body.appendChild(area);
                area.select();
                var ok = document.execCommand('copy');
                document.body.removeChild(area);
                return ok;
            }

            document.querySelectorAll('[data-copy]').forEach(function (button) {
                button.hidden = false;
                button.addEventListener('click', function () {
                    var text = button.getAttribute('data-copy');
                    var done = function () {
                        button.textContent = 'Copied';
                        setTimeout(function () { button.textContent = 'Copy'; }, 2000);
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text).then(done, function () { if (fallbackCopy(text)) done(); });
                    } else if (fallbackCopy(text)) {
                        done();
                    }
                });
            });
        })();
    </script>
    @if (Route::has('pwa.manifest'))
        <script>
            // Installable app. The service worker stores only fonts, icons and the offline notice, never pages.
            if ('serviceWorker' in navigator && window.isSecureContext) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('{{ asset('sw.js') }}', { scope: '/' }).catch(function () {});
                });
            }
        </script>
    @endif
    @stack('scripts')
</body>
</html>

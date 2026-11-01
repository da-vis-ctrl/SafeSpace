<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'You are not alone') · {{ config('app.name') }}</title>
    <style>
        :root {
            --green: #2f6f62; --green-dark: #24574d; --green-soft: #eaf3f0;
            --ink: #1f2a2a; --muted: #5b6b6b; --bg: #f6f8f7; --line: #dfe6e3; --field: #9fb3ad;
            --danger: #b42318; --danger-dark: #8f1c13; --warn: #e08a1e; --warn-soft: #fff4e5;
        }
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; margin: 0; background: var(--bg); color: var(--ink); line-height: 1.55; }
        body.drawer-open { overflow: hidden; }
        a { color: var(--green); }
        a:hover { color: var(--green-dark); }
        :focus-visible { outline: 3px solid #f2b84b; outline-offset: 2px; }
        .muted { color: var(--muted); font-size: .9rem; }

        .skip { position: absolute; left: -9999px; }
        .skip:focus { left: 12px; top: 8px; background: #fff; padding: 8px 12px; border-radius: 6px; z-index: 40; }

        header { background: #fff; border-bottom: 1px solid var(--line); }
        .bar { max-width: 720px; margin: 0 auto; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .brand { font-weight: 700; color: var(--green); text-decoration: none; font-size: 1.2rem; }
        .top-nav { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .top-nav form { display: inline; margin: 0; }
        .help-link { color: var(--danger); font-weight: 600; }
        .help-link:hover { color: var(--danger-dark); }

        /* Profile button and side drawer */
        .profile-btn { display: inline-flex; align-items: center; gap: 8px; background: var(--green-soft); border: 1px solid var(--line); border-radius: 999px; padding: 4px 14px 4px 4px; font: inherit; color: var(--ink); cursor: pointer; }
        .avatar { width: 32px; height: 32px; border-radius: 50%; background: var(--green); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; flex: none; }
        .overlay { position: fixed; inset: 0; background: rgba(15, 25, 23, .35); z-index: 20; }
        .drawer { position: fixed; top: 0; right: 0; height: 100%; width: min(320px, 88vw); background: #fff; z-index: 30; box-shadow: -4px 0 20px rgba(0, 0, 0, .12); display: flex; flex-direction: column; padding: 16px; overflow-y: auto; }
        .drawer[hidden], .overlay[hidden] { display: none; }
        .drawer-head { display: flex; align-items: center; gap: 12px; padding-bottom: 12px; border-bottom: 1px solid var(--line); }
        .drawer-close { margin-left: auto; background: none; border: 0; font-size: 1.6rem; line-height: 1; cursor: pointer; color: var(--muted); padding: 4px 8px; }
        .menu, .submenu { list-style: none; margin: 0; padding: 0; }
        .menu { margin-top: 8px; }
        .menu a { display: block; padding: 10px 8px; border-radius: 6px; text-decoration: none; color: var(--ink); }
        .menu a:hover, .menu a[aria-current="page"] { background: var(--green-soft); }
        .menu-row { display: flex; align-items: center; }
        .menu-row a { flex: 1; }
        .chev { background: none; border: 0; cursor: pointer; font-size: 1rem; padding: 10px 12px; color: var(--muted); transition: transform .15s; }
        .chev[aria-expanded="true"] { transform: rotate(180deg); }
        .submenu a { padding-left: 24px; font-size: .95rem; color: var(--muted); }
        .drawer-foot { margin-top: auto; padding-top: 12px; border-top: 1px solid var(--line); }
        @media (prefers-reduced-motion: no-preference) {
            .drawer { animation: slide-in .18s ease-out; }
            @keyframes slide-in { from { transform: translateX(100%); } to { transform: none; } }
        }

        main { max-width: 720px; margin: 0 auto; padding: 28px 20px; }
        h1 { color: var(--green); margin: 0 0 8px; font-size: 1.6rem; line-height: 1.25; }
        h2 { margin: 0 0 8px; font-size: 1.2rem; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 24px; }
        .card + .card { margin-top: 16px; }
        .card-danger { border-color: var(--danger); }
        .card-danger h2 { color: var(--danger); }

        label { display: block; font-weight: 500; margin-top: 16px; }
        .check { display: flex; gap: 10px; align-items: flex-start; font-weight: 400; }
        .check input { margin-top: 5px; }
        input[type=text], input[type=password], textarea, select {
            width: 100%; padding: 10px 12px; border: 1px solid var(--field); border-radius: 6px;
            font: inherit; margin-top: 4px; background: #fff; color: var(--ink);
        }
        [aria-invalid="true"] { border-color: var(--danger); box-shadow: 0 0 0 1px var(--danger); }

        /* Show/Hide password (added by script) */
        .pw-wrap { position: relative; }
        .pw-wrap input { padding-right: 72px; }
        .pw-toggle { position: absolute; right: 6px; top: calc(50% + 2px); transform: translateY(-50%); background: none; border: 0; color: var(--green); font: inherit; font-size: .9rem; font-weight: 600; cursor: pointer; padding: 6px 8px; }

        .btn { display: inline-block; background: var(--green); color: #fff; border: 0; border-radius: 6px; padding: 10px 18px; font: inherit; cursor: pointer; text-decoration: none; margin-top: 16px; }
        .btn:hover { background: var(--green-dark); color: #fff; }
        .btn-outline { background: #fff; color: var(--green); border: 1px solid var(--green); margin-top: 0; width: 100%; }
        .btn-outline:hover { background: var(--green-soft); color: var(--green-dark); }
        .btn-danger { background: var(--danger); }
        .btn-danger:hover { background: var(--danger-dark); }
        .btn-link { background: none; border: 0; padding: 0; color: var(--green); text-decoration: underline; cursor: pointer; font: inherit; }
        .copy-btn { background: #fff; border: 1px solid var(--green); color: var(--green); border-radius: 6px; padding: 4px 12px; font: inherit; font-size: .9rem; font-weight: 500; cursor: pointer; }
        .copy-btn:hover { background: var(--green-soft); }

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
        .settings-list { list-style: none; margin: 16px 0 0; padding: 0; background: #fff; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; }
        .settings-list li + li { border-top: 1px solid var(--line); }
        .settings-list a { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; text-decoration: none; color: var(--ink); }
        .settings-list a:hover { background: var(--green-soft); }
        .settings-list .what { display: block; font-weight: 600; }
        .settings-list .detail { display: block; color: var(--muted); font-size: .9rem; }
        .settings-list .go { color: var(--muted); font-size: 1.4rem; line-height: 1; }
        .settings-list .danger .what { color: var(--danger); }

        .notice { background: var(--warn-soft); border-left: 4px solid var(--warn); padding: 12px 16px; border-radius: 6px; font-size: .95rem; margin-top: 12px; }
        .status { background: var(--green-soft); border-left: 4px solid var(--green); padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }

        footer { max-width: 720px; margin: 0 auto; padding: 8px 20px 40px; }

        /* Bigger tap target for the Settings arrow in the drawer (44px minimum) */
        .chev { min-width: 44px; min-height: 44px; }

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
        }
       </style>
    @stack('styles')
</head>
<body>
    <a class="skip" href="#main">Skip to main content</a>

    <header>
        <div class="bar">
            <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
            <div class="top-nav">
                <a class="help-link" href="{{ route('help') }}">Get help now</a>
                @auth
                      <button type="button" class="profile-btn" id="profile-toggle" aria-label="My profile" aria-expanded="false" aria-controls="profile-menu">
                        <span class="avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->alias, 0, 1)) }}</span>
                        <span class="profile-label">My profile</span>
                    </button>
                    <noscript>
                        <a href="{{ route('settings.show') }}">Settings</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn-link">Log out</button>
                        </form>
                    </noscript>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                    <a href="{{ route('register') }}">Join</a>
                @endauth
            </div>
        </div>
    </header>

    @auth
        @php
            $me = auth()->user();
            $onSettings = request()->routeIs('settings.*');
        @endphp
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
                    <li><a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a></li>

                    @if ($me->hasRole(\App\Enums\Role::Counsellor))
                        <li><a href="{{ route('counsellor.home') }}">Counsellor area</a></li>
                    @endif
                    @if ($me->hasRole(\App\Enums\Role::Moderator))
                        <li><a href="{{ route('moderation.home') }}">Moderation area</a></li>
                    @endif
                    @if ($me->hasRole(\App\Enums\Role::Admin))
                        <li><a href="{{ route('admin.home') }}">Admin area</a></li>
                    @endif

                    <li>
                        <div class="menu-row">
                            <a href="{{ route('settings.show') }}" @if ($onSettings) aria-current="page" @endif>Settings</a>
                            <button type="button" class="chev" data-expand aria-controls="settings-sub"
                                    aria-expanded="{{ $onSettings ? 'true' : 'false' }}" aria-label="Show settings options">&#9662;</button>
                        </div>
                        <ul class="submenu" id="settings-sub" @unless ($onSettings) hidden @endunless>
                            <li><a href="{{ route('settings.alias.edit') }}">Change alias</a></li>
                            <li><a href="{{ route('settings.password.edit') }}">Password</a></li>
                            <li><a href="{{ route('settings.recovery-codes.edit') }}">Recovery codes</a></li>
                            <li><a href="{{ route('settings.export.edit') }}">Download my data</a></li>
                            <li><a href="{{ route('settings.delete') }}">Delete my account</a></li>
                        </ul>
                    </li>

                    <li><a href="{{ route('help') }}">Get help now</a></li>
                </ul>
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="drawer-foot">
                @csrf
                <button type="submit" class="btn btn-outline">Log out</button>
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
            <em>Verified contacts will be added after confirmation with the university counselling office.</em>
            <a href="{{ route('help') }}">Get help now</a>
        </div>
    </footer>

    <script>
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
</body>
</html>
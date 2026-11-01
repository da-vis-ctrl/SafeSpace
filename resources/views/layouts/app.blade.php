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
        a { color: var(--green); }
        a:hover { color: var(--green-dark); }
        :focus-visible { outline: 3px solid #f2b84b; outline-offset: 2px; }

        .skip { position: absolute; left: -9999px; }
        .skip:focus { left: 12px; top: 8px; background: #fff; padding: 8px 12px; border-radius: 6px; z-index: 10; }

        header { background: #fff; border-bottom: 1px solid var(--line); }
        .bar { max-width: 720px; margin: 0 auto; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .brand { font-weight: 700; color: var(--green); text-decoration: none; font-size: 1.2rem; }
        nav { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        nav .who { color: var(--muted); }
        nav form { display: inline; margin: 0; }

        main { max-width: 720px; margin: 0 auto; padding: 28px 20px; }
        h1 { color: var(--green); margin: 0 0 8px; font-size: 1.6rem; line-height: 1.25; }
        h2 { margin: 0 0 8px; font-size: 1.2rem; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 24px; }
        .card + .card { margin-top: 16px; }
        .card-danger { border-color: var(--danger); }
        .card-danger h2 { color: var(--danger); }

        label { display: block; font-weight: 500; margin-top: 16px; }
        input[type=text], input[type=password], textarea, select {
            width: 100%; padding: 10px 12px; border: 1px solid var(--field); border-radius: 6px;
            font: inherit; margin-top: 4px; background: #fff; color: var(--ink);
        }
        [aria-invalid="true"] { border-color: var(--danger); box-shadow: 0 0 0 1px var(--danger); }

        .btn { display: inline-block; background: var(--green); color: #fff; border: 0; border-radius: 6px; padding: 10px 18px; font: inherit; cursor: pointer; text-decoration: none; margin-top: 16px; }
        .btn:hover { background: var(--green-dark); color: #fff; }
        .btn-danger { background: var(--danger); }
        .btn-danger:hover { background: var(--danger-dark); }
        .btn-link { background: none; border: 0; padding: 0; color: var(--green); text-decoration: underline; cursor: pointer; font: inherit; }

        .error { color: var(--danger); font-size: .92rem; margin: 6px 0 0; }
        .hint { color: var(--muted); font-size: .92rem; margin: 4px 0 0; }
        .alias { font-size: 1.6rem; font-weight: 700; color: var(--green); margin: 4px 0; }
        .alias-box { border: 2px solid var(--green); background: var(--green-soft); border-radius: 8px; padding: 12px; font-size: 1.4rem; font-weight: 700; text-align: center; margin: 8px 0; }
        .codes { list-style: none; padding: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; font-family: ui-monospace, Consolas, monospace; font-size: 1.15rem; }
        .codes li { background: var(--bg); border: 1px solid var(--line); border-radius: 6px; padding: 8px 12px; }
        .toc { list-style: none; padding: 0; margin: 8px 0 0; display: flex; flex-wrap: wrap; gap: 6px 18px; }

        .notice { background: var(--warn-soft); border-left: 4px solid var(--warn); padding: 12px 16px; border-radius: 6px; font-size: .95rem; margin-top: 12px; }
        .status { background: var(--green-soft); border-left: 4px solid var(--green); padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }

        footer { max-width: 720px; margin: 0 auto; padding: 8px 20px 40px; }

        @media (max-width: 480px) {
            main { padding: 20px 14px; }
            .card { padding: 18px; }
            .codes { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <a class="skip" href="#main">Skip to main content</a>

    <header>
        <div class="bar">
            <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
            <nav aria-label="Account">
                @auth
                    <span class="who">{{ auth()->user()->alias }}</span>
                    <a href="{{ route('settings.show') }}">Settings</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-link">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                    <a href="{{ route('register') }}">Join</a>
                @endauth
            </nav>
        </div>
    </header>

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
        </div>
    </footer>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'You are not alone') · {{ config('app.name') }}</title>
    <style>
        :root { --green: #2f6f62; --ink: #1f2a2a; --muted: #5b6b6b; --bg: #f6f8f7; --line: #dfe6e3; }
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; margin: 0; background: var(--bg); color: var(--ink); line-height: 1.5; }
        header { background: #fff; border-bottom: 1px solid var(--line); }
        .bar { max-width: 720px; margin: 0 auto; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .brand { font-weight: 700; color: var(--green); text-decoration: none; font-size: 1.2rem; }
        nav a { color: var(--green); margin-left: 16px; }
        main { max-width: 720px; margin: 0 auto; padding: 32px 20px; }
        h1 { color: var(--green); margin-top: 0; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 24px; }
        label { display: block; font-weight: 600; margin-top: 16px; }
        input[type=password] { width: 100%; padding: 10px; border: 1px solid #b8c4c0; border-radius: 6px; font-size: 1rem; margin-top: 4px; }
        .btn { display: inline-block; background: var(--green); color: #fff; border: 0; border-radius: 6px; padding: 10px 18px; font-size: 1rem; cursor: pointer; text-decoration: none; }
        .btn-link { background: none; border: 0; color: var(--green); text-decoration: underline; cursor: pointer; font-size: .95rem; padding: 0; }
        .error { color: #b42318; font-size: .9rem; margin: 4px 0 0; }
        .hint { color: var(--muted); font-size: .9rem; margin: 4px 0 0; }
        .alias { font-size: 1.6rem; font-weight: 700; color: var(--green); margin: 4px 0; }
        footer { max-width: 720px; margin: 0 auto; padding: 8px 20px 40px; }
        .notice { background: #fff4e5; border-left: 4px solid #e08a1e; padding: 12px 16px; border-radius: 6px; font-size: .95rem; }
    </style>
</head>
<body>
    <header>
        <div class="bar">
            <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>
            <nav>
                @auth
                    <span>{{ auth()->user()->alias }}</span>
                    <a href="{{ route('settings.show') }}" style="margin-left:12px">Settings</a>
                    <form method="POST" action="{{ route('logout') }}" style="display:inline; margin-left:12px">
    @csrf
  <button type="submit" style="background:none; border:0; padding:0; color:inherit; font:inherit; text-decoration:underline; cursor:pointer">Log out</button>
</form>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                    <a href="{{ route('register') }}">Join</a>
                @endauth
            </nav>
        </div>
    </header>

    <main>
        @if (session('status'))
    <div class="notice" role="status" style="margin-bottom:16px">{{ session('status') }}</div>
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
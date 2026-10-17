<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}: You are not alone</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #f6f8f7; color: #1f2a2a; }
        main { max-width: 640px; margin: 0 auto; padding: 48px 20px; }
        h1 { color: #2f6f62; margin-bottom: 8px; }
        .notice { background: #fff4e5; border-left: 4px solid #e08a1e; padding: 16px; border-radius: 6px; margin-top: 32px; }
    </style>
</head>
<body>
    <main>
        <h1>{{ config('app.name') }}</h1>
        <p>A safe, anonymous place for university students to share, reflect and find support.</p>

        <div class="notice" role="note">
            <strong>{{ config('app.name') }} is not an emergency service.</strong>
            <p>If you are in immediate danger or thinking about harming yourself, please contact
               emergency help right away.</p>
            <p><em>Sample contact: verified numbers will be added after confirmation with the university counselling office.</em></p>
        </div>
    </main>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ \App\Models\StudySmart\SiteSetting::get('site.name', 'StudySmart') }} · Back shortly</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: Poppins, Arial, sans-serif; background: #f5f7fb; color: #0f172a; }
        main { max-width: 480px; padding: 40px 28px; text-align: center; background: #fff; border-radius: 20px; box-shadow: 0 12px 30px rgba(15, 23, 42, .08); margin: 16px; }
        .mark { width: 56px; height: 56px; border-radius: 16px; background: #2563eb; display: inline-grid; place-items: center; margin-bottom: 18px; }
        h1 { font-size: 22px; margin: 0 0 10px; }
        p { color: #475569; line-height: 1.6; margin: 0 0 22px; }
        a { display: inline-block; padding: 12px 20px; border-radius: 12px; background: #2563eb; color: #fff; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <div class="mark" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 48 48"><path d="M13 25 L21 33 L35 15" fill="none" stroke="#fff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <h1>{{ isset($message) && $message !== '' ? 'We are updating StudySmart' : 'Something went wrong' }}</h1>
        <p>{{ $message ?? 'Please try again in a moment.' }}</p>
        <a href="{{ url('/') }}">Back to the home page</a>
    </main>
</body>
</html>

{{-- Error pages (404, 403, 419, 500, 503): same quiet look as the offline screen. Self-contained on purpose:
     they must still show when the app itself is having trouble. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#EEEEEB">
<meta name="robots" content="noindex">
<title>@yield('title') - SWITCH</title>
<link rel="icon" href="{{ asset('images/favicon.ico') }}">
<style>
    :root { color-scheme: light dark; }
    html, body { margin: 0; height: 100%; }
    body { display: flex; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box;
        background: #EEEEEB; color: #16161A; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; -webkit-font-smoothing: antialiased; text-align: center; }
    .box { max-width: 340px; }
    img { width: 64px; height: 64px; border-radius: 16px; display: block; margin: 0 auto 22px; }
    .code { font-size: 12px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #8A8A92; margin: 0 0 8px; }
    h1 { font-size: 20px; font-weight: 600; letter-spacing: -.01em; margin: 0 0 8px; }
    p { font-size: 15px; line-height: 1.5; color: #6B6B73; margin: 0 0 26px; }
    .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
    a, button { appearance: none; border: 0; border-radius: 16px; height: 50px; padding: 0 26px; min-width: 150px; box-sizing: border-box;
        display: inline-flex; align-items: center; justify-content: center; text-decoration: none;
        background: #16161A; color: #fff; font: inherit; font-size: 15px; font-weight: 600; cursor: pointer; }
    .light { background: #fff; color: #16161A; box-shadow: inset 0 0 0 1px rgba(22,22,26,.12); }
    a:active, button:active { transform: scale(.98); }
    @media (prefers-color-scheme: dark) {
        body { background: #141415; color: #ECECEE; } p { color: #9A9AA2; }
        a, button { background: #F5F5F7; color: #16161A; } .light { background: #232326; color: #ECECEE; box-shadow: inset 0 0 0 1px rgba(255,255,255,.12); }
    }
</style>
</head>
<body>
<div class="box">
    <img src="{{ asset('images/app/icon-192.png') }}" alt="">
    <div class="code">@yield('code')</div>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <div class="actions">
        @hasSection('actions')
            @yield('actions')
        @else
            <button type="button" class="light" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')">Go back</button>
            <a href="{{ url('/') }}">Home</a>
        @endif
    </div>
</div>
</body>
</html>

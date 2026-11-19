{{--
    Low-data head (Rev 9) — technician app and login page.
    One small stylesheet (php artisan assets:tech-lite), the phone's own font, no icon fonts,
    no template JavaScript and no CDN downloads. Icons are inline SVG.
--}}
<link rel="stylesheet" href="{{ asset('css/tech-lite.css') }}?v={{ @filemtime(public_path('css/tech-lite.css')) }}">
@yield('css')

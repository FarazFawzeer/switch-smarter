<meta charset="utf-8" />
@include('layouts.partials.theme-boot')
<title>{{ $subtitle }} - Switch Smarter</title>
{{-- viewport-fit=cover: the safe-area insets (notch, home bar) become available to the CSS.
     Pinch-zoom stays allowed (accessibility); the zoom-on-tap is removed with 16px fields instead. --}}
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<style id="ss-mobile-fit">
    /* phones & tablets: no browser "disturbance" — no zoom when a field is tapped, no double-tap zoom,
       no sideways wobble, no grey flash on tap, no text resizing when the phone is turned */
    html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; -webkit-tap-highlight-color: transparent; }
    /* (sideways scrolling is already blocked by the theme's body overflow-x; setting it on <html> too would break sticky headers) */
    a, button, input, select, textarea, label, summary, [role="button"], .btn { touch-action: manipulation; }
    @media (pointer: coarse), (max-width: 767.98px) {
        /* iOS zooms the page into any field under 16px — keep every field at 16px on touch screens */
        input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]):not([type="color"]),
        select, textarea, .form-control, .form-select { font-size: 16px !important; }
    }
</style>
<meta name="description" content="Switch Smarter: Elevator maintenance management system for scheduling, tracking, and managing PPM, repair, and breakdown work across your maintenance contracts." />
<meta name="author" content="Switch Smarter" />
<meta name="keywords" content="Switch Smarter, elevator maintenance, PPM scheduling, maintenance management, technician tracking" />
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="robots" content="noindex, nofollow" />
{{-- browser bar / status bar colour = the app background (kept in step with dark mode by theme-boot) --}}
<meta name="theme-color" content="#EEEEEB">
<script>(function () { if (document.documentElement.getAttribute('data-bs-theme') === 'dark') document.querySelector('meta[name="theme-color"]').setAttribute('content', '#141415'); })();</script>

{{-- installable app (Add to Home Screen): opens full-screen, own icon, own name --}}
<link rel="manifest" href="{{ asset('manifest.json') }}">
<meta name="application-name" content="SWITCH">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="SWITCH">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="apple-touch-icon" href="{{ asset('images/app/apple-touch-icon.png') }}">

<!-- App favicon -->
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/app/favicon-32.png') }}?v={{ @filemtime(public_path('images/app/favicon-32.png')) }}">
<link rel="shortcut icon" href="{{ asset('images/favicon.ico') }}?v={{ @filemtime(public_path('images/favicon.ico')) }}">
<script>
    // app worker (public/sw.js): offline screen + faster loading of the app's own files. Pages/data are never cached.
    if ('serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', function () { navigator.serviceWorker.register(@json(asset('sw.js'))).catch(function () {}); });
    }
    // Android/Chrome "Install app": keep the browser's offer so the app can show it at the right moment (Profile)
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); window.__ssInstall = e; document.dispatchEvent(new Event('ss:installable')); });
</script>
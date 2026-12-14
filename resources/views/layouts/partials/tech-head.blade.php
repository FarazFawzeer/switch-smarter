{{--
    Low-data head (Rev 9) — technician app and login page.
    One small stylesheet (php artisan assets:tech-lite), the phone's own font, no icon fonts,
    no template JavaScript and no CDN downloads. Icons are inline SVG.
--}}
<link rel="stylesheet" href="{{ asset('css/tech-lite.css') }}?v={{ @filemtime(public_path('css/tech-lite.css')) }}">
{{-- the system pop-up design (about 3 KB, no library) --}}
<link rel="stylesheet" href="{{ asset('css/ss-dialog.css') }}?v={{ @filemtime(public_path('css/ss-dialog.css')) }}">
<script src="{{ asset('js/ss-dialog.js') }}?v={{ @filemtime(public_path('js/ss-dialog.js')) }}" defer></script>
{{-- one validation style for every form (about 4 KB) --}}
<script src="{{ asset('js/ss-validate.js') }}?v={{ @filemtime(public_path('js/ss-validate.js')) }}" defer></script>
<script src="{{ asset('js/form-feedback.js') }}?v={{ @filemtime(public_path('js/form-feedback.js')) }}" defer></script>
@yield('css')

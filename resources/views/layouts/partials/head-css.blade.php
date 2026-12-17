<!-- Google Font Family link -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..700&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
{{-- one pop-up design for the whole system (also themes the SweetAlert pop-ups) --}}
<link rel="stylesheet" href="{{ asset('css/ss-dialog.css') }}?v={{ @filemtime(public_path('css/ss-dialog.css')) }}">
<script src="{{ asset('js/ss-dialog.js') }}?v={{ @filemtime(public_path('js/ss-dialog.js')) }}"></script>
{{-- one validation style for every form (replaces the browser's "Please fill out this field." bubble) --}}
<script src="{{ asset('js/ss-validate.js') }}?v={{ @filemtime(public_path('js/ss-validate.js')) }}"></script>
@yield('css')

@vite([ 'resources/scss/icons.scss', 'resources/scss/style.scss'])

{{-- App theme (sidebar, topbar, dark mode) — plain CSS, no build needed --}}
<link rel="stylesheet" href="{{ asset('css/switch-theme.css') }}?v={{ @filemtime(public_path('css/switch-theme.css')) }}">
{{-- one colour per job status, shared with the technician app --}}
<link rel="stylesheet" href="{{ asset('css/status-colors.css') }}?v={{ @filemtime(public_path('css/status-colors.css')) }}">
{{-- SWITCH UI v3: the design system (loaded last — sets the final look of every screen) --}}
<link rel="stylesheet" href="{{ asset('css/ss-ui.css') }}?v={{ @filemtime(public_path('css/ss-ui.css')) }}">

@vite([ 'resources/js/config.js'])
<!DOCTYPE html>
<html lang="en" @yield('html-attribute')>

<head>
    @include('layouts.partials/title-meta')

    {{-- Rev 9: low-data head — one small stylesheet, no web fonts / icon fonts / CDN scripts --}}
    @include('layouts.partials.tech-head')
    {{-- one colour per job status, shared with the office screens --}}
    <link rel="stylesheet" href="{{ asset('css/status-colors.css') }}?v={{ @filemtime(public_path('css/status-colors.css')) }}">
    {{-- technician app design (v4) --}}
    <link rel="stylesheet" href="{{ asset('css/tech-app.css') }}?v={{ @filemtime(public_path('css/tech-app.css')) }}">
</head>

<body class="technician-app">

    <div class="app-wrapper">

        @include('layouts.partials/technician-topbar')

        <div class="page-content">

            <div class="container-fluid">

                @yield('content')

            </div>

            @include('layouts.partials/footer')
        </div>

    </div>

    {{-- Rev 9: no template JavaScript bundle (the technician pages don't use it) --}}
    @yield('scripts')
    @stack('scripts')

</body>

</html>
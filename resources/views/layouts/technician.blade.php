<!DOCTYPE html>
<html lang="en" @yield('html-attribute')>

<head>
    @include('layouts.partials/title-meta')

    {{-- Rev 9: low-data head — one small stylesheet, no web fonts / icon fonts / CDN scripts --}}
    @include('layouts.partials.tech-head')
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
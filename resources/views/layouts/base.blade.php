<!DOCTYPE html>
<html @yield('html-attribute')>

<head>
    @include('layouts.partials/title-meta')

    @hasSection('lite')
        {{-- Rev 9: low-data pages (login) — technicians often sign in on weak mobile data --}}
        @include('layouts.partials.tech-head')
    @else
        @include('layouts.partials/head-css')
    @endif
</head>

<body @yield('body-attribuet')>

    @yield('content')

    @hasSection('lite')
        @yield('scripts')
    @else
        @include('layouts.partials/vendor-scripts')
    @endif

</body>

</html>
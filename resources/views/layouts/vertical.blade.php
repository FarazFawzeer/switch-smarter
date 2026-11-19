<!DOCTYPE html>
<html lang="en" @yield('html-attribute')>

<head>
    @include('layouts.partials/title-meta')

    @include('layouts.partials/head-css')
</head>

<body>

    <div class="app-wrapper">

        @include('layouts.partials/sidebar')

        @include('layouts.partials/topbar')

        <div class="page-content">

            <div class="container-fluid">

                @yield('content')

            </div>

            @include('layouts.partials/footer')
        </div>

    </div>

    @include('layouts.partials/vendor-scripts')
    <script src="{{ asset('js/table-filters.js') }}?v={{ @filemtime(public_path('js/table-filters.js')) }}"></script>
    <script src="{{ asset('js/form-feedback.js') }}?v={{ @filemtime(public_path('js/form-feedback.js')) }}"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    @stack('scripts')

</body>

</html>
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
    <script src="{{ asset('js/ss-sidebar.js') }}?v={{ @filemtime(public_path('js/ss-sidebar.js')) }}"></script>
    <script src="{{ asset('js/ss-tables.js') }}?v={{ @filemtime(public_path('js/ss-tables.js')) }}"></script>
    <script src="{{ asset('js/table-filters.js') }}?v={{ @filemtime(public_path('js/table-filters.js')) }}"></script>
    <script src="{{ asset('js/form-feedback.js') }}?v={{ @filemtime(public_path('js/form-feedback.js')) }}"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    @stack('scripts')
    @if ($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var form = document.querySelector('.page-content form[method="POST"], .page-content form[method="post"]');
                ssFormErrors(form, @json($errors->getMessages()));
            });
        </script>
    @endif
    @if (session('success'))
        <script>document.addEventListener('DOMContentLoaded', function () { ssDialog.toast(@json(session('success')), 'success'); });</script>
    @endif
    @if (session('error'))
        <script>document.addEventListener('DOMContentLoaded', function () { ssDialog.alert({ type: 'error', title: 'Could not complete that', message: @json(session('error')) }); });</script>
    @endif

</body>

</html>
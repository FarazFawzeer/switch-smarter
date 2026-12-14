@extends('layouts.technician', ['subtitle' => 'Profile'])

@section('content')
    <div class="ta-profile">
        <span class="ta-avatar"><img src="{{ user_avatar($user->image_path, $user->name) }}" alt=""></span>
        <h2>{{ $user->name }}</h2>
        <p>Technician{{ optional($user->shift)->name ? ' · ' . $user->shift->name . ' shift' : '' }}</p>
    </div>

    <div class="ta-card">
        <dl class="ta-kv">
            <div><dt>Employee ID</dt><dd>{{ $user->employee_id ?? '—' }}</dd></div>
            <div><dt>Phone</dt><dd>{{ $user->contact_no ?? '—' }}</dd></div>
            <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
            <div><dt>Supervisor</dt><dd>{{ optional($user->supervisor)->name ?? '—' }}</dd></div>
        </dl>
    </div>

    <div class="ta-menu">
        <a href="{{ route('technician.leave.index') }}" class="ta-menu-row">
            <x-ui-icon name="file-text" /><span>Leave requests</span><x-ui-icon name="chevron-right" />
        </a>
        <a href="{{ route('technician.timesheet') }}" class="ta-menu-row">
            <x-ui-icon name="clock" /><span>My timesheet</span><x-ui-icon name="chevron-right" />
        </a>
        <button type="button" class="ta-menu-row" id="taInstall" hidden>
            <x-ui-icon name="download" /><span>Install app</span><small>Home Screen</small>
        </button>
        <button type="button" class="ta-menu-row ta-theme" id="taTheme">
            <x-ui-icon name="moon" class="ta-moon" /><x-ui-icon name="sun" class="ta-sun" />
            <span>Dark mode</span>
            <small id="taThemeState"></small>
        </button>
    </div>

    <div class="ta-menu">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="ta-menu-row is-danger"><x-ui-icon name="logout" /><span>Log out</span></button>
        </form>
    </div>

    <div class="ta-brandline">
        <img src="{{ asset('images/switch-logo-dark.png') }}" alt="SWITCH" class="on-light">
        <img src="{{ asset('images/switch-logo-light.png') }}" alt="SWITCH" class="on-dark">
        <span>SWITCH CMMS · Technician app</span>
    </div>

    <script>
        (function () {
            var html = document.documentElement, state = document.getElementById('taThemeState');
            function paint() { state.textContent = html.getAttribute('data-bs-theme') === 'dark' ? 'On' : 'Off'; }
            paint();
            document.getElementById('taTheme').addEventListener('click', function () {
                html.setAttribute('data-bs-theme', html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
                paint();
            });
        })();
    
        // ===== Install app (only offered when it isn't already installed) =====
        (function () {
            const row = document.getElementById('taInstall');
            if (!row) return;
            const installed = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
            if (installed) return;
            const ua = navigator.userAgent;
            const isIOS = /iPhone|iPad|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            const show = () => { row.hidden = false; };
            if (window.__ssInstall) show();
            document.addEventListener('ss:installable', show);
            if (isIOS) show();
            row.addEventListener('click', async () => {
                if (window.__ssInstall) {
                    window.__ssInstall.prompt();
                    const choice = await window.__ssInstall.userChoice;
                    window.__ssInstall = null;
                    if (choice && choice.outcome === 'accepted') { row.hidden = true; ssDialog.done('SWITCH is on your Home Screen.'); }
                    return;
                }
                if (isIOS) {
                    ssDialog.open({ type: 'info', title: 'Add SWITCH to your Home Screen',
                        html: '<p>In Safari, tap <strong>Share</strong> (the square with an arrow), then <strong>Add to Home Screen</strong>.</p><p>SWITCH will open full-screen, like an app.</p>',
                        confirmText: 'OK' });
                }
            });
            window.addEventListener('appinstalled', () => { row.hidden = true; });
        })();
    </script>
@endsection

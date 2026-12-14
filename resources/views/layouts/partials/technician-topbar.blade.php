@php
    $taUser = Auth::user();
    $taHome = request()->routeIs('technician.jobs.index');
@endphp

{{-- Inner screens: the screen's name + your photo (opens Profile). Home has its own greeting header. --}}
@unless ($taHome)
    <header class="ta-topbar">
        @isset($back)
            <a href="{{ $back }}" class="ta-icon-btn ta-back" aria-label="Back"><x-ui-icon name="arrow-left" /></a>
        @endisset
        <h1 class="ta-topbar-title">{{ $subtitle ?? 'SWITCH' }}</h1>
        <a href="{{ route('technician.profile') }}" class="ta-avatar" aria-label="My profile">
            <img src="{{ user_avatar($taUser->image_path, $taUser->name) }}" alt="">
        </a>
    </header>
@endunless

{{-- Floating tab bar + the main action (new activity) beside it --}}
<div class="ta-dock">
    <script>
    // keyboard open on a phone → tab bar and action bar step aside (see .ta-typing in tech-app.css)
    (function () {
        if (!window.matchMedia || !matchMedia('(pointer: coarse)').matches) return;
        var typing = function (el) {
            if (!el) return false;
            if (el.isContentEditable || el.tagName === 'TEXTAREA') return true;
            return el.tagName === 'INPUT' && /^(text|search|email|tel|url|number|password)$/i.test(el.type || 'text');
        };
        document.addEventListener('focusin', function (e) { if (typing(e.target)) document.body.classList.add('ta-typing'); });
        document.addEventListener('focusout', function () {
            setTimeout(function () { if (!typing(document.activeElement)) document.body.classList.remove('ta-typing'); }, 120);
        });
    })();
</script>
<nav class="ta-tabbar" aria-label="Main">
        <a href="{{ route('technician.jobs.index') }}" class="ta-tab {{ $taHome ? 'active' : '' }}" aria-label="Home">
            <x-ui-icon name="home" /><span>Home</span>
        </a>
        <a href="{{ route('technician.jobs.browse') }}" class="ta-tab {{ request()->routeIs('technician.jobs.browse', 'technician.jobs.show', 'technician.jobs.find-unit') ? 'active' : '' }}" aria-label="Jobs">
            <x-ui-icon name="clipboard" /><span>Jobs</span>
        </a>
        <a href="{{ route('technician.schedule') }}" class="ta-tab {{ request()->routeIs('technician.schedule') ? 'active' : '' }}" aria-label="Schedule">
            <x-ui-icon name="calendar" /><span>Schedule</span>
        </a>
        <a href="{{ route('technician.profile') }}" class="ta-tab {{ request()->routeIs('technician.profile', 'technician.leave.*', 'technician.timesheet') ? 'active' : '' }}" aria-label="Profile">
            <x-ui-icon name="user" /><span>Profile</span>
        </a>
    </nav>
    <a href="{{ route('technician.activities.select') }}" class="ta-fab" aria-label="New activity"><x-ui-icon name="plus" stroke="2.2" /></a>
</div>

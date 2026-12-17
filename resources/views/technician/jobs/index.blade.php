@extends('layouts.technician', ['subtitle' => 'Home'])

@section('content')
@php
    $me = Auth::user();
    $firstName = ucfirst((string) \Illuminate\Support\Str::of($me->name)->trim()->explode(' ')->first());
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

    $todayTotal = $todaysSchedule->count();
    $todayDone = $todaysSchedule->where('status', 'completed')->count();
    $todayLeft = $todayTotal - $todayDone;
    $todayPct = $todayTotal ? (int) round($todayDone / $todayTotal * 100) : 0;
    $ringLen = 2 * M_PI * 33;                       // circumference of the progress ring (r = 33)

    $typeLabel = ['ppm' => 'PPM', 'casual_job' => 'Casual Job', 'repair' => 'Repair', 'breakdown' => 'Breakdown'];
    $typeIcon = ['ppm' => 'calendar', 'casual_job' => 'briefcase', 'repair' => 'wrench', 'breakdown' => 'alert'];
    // status → [row state, tag text]
    $state = [
        'in_progress' => ['live', 'Ongoing'],
        'on_hold'     => ['hold', 'Saved'],
        'pending'     => ['todo', 'To do'],
        'completed'   => ['done', 'Done'],
    ];
@endphp

{{-- Header: photo · greeting · light/dark --}}
<header class="ta-head">
    <a href="{{ route('technician.profile') }}" class="ta-avatar" aria-label="My profile">
        <img src="{{ user_avatar($me->image_path, $me->name) }}" alt="">
    </a>
    <div class="ta-head-text">
        <p>{{ $greeting }}</p>
        <h1>{{ $firstName }}</h1>
    </div>
    <button type="button" class="ta-icon-btn ta-theme" id="taTheme" aria-label="Switch light / dark">
        <x-ui-icon name="moon" class="ta-moon" /><x-ui-icon name="sun" class="ta-sun" />
    </button>
</header>

{{-- Today at a glance --}}
<section class="ta-hero">
    <div class="ta-hero-top">
        <div class="ta-hero-copy">
            <p class="ta-hero-label">Today · {{ now()->format('D, j M') }}</p>
            <p class="ta-hero-num"><strong>{{ $todayTotal }}</strong><span>{{ $todayTotal === 1 ? 'job' : 'jobs' }}</span></p>
            <p class="ta-hero-hint">
                @if (! $todayTotal) Nothing scheduled yet
                @elseif (! $todayLeft) All done for today
                @else {{ $todayLeft }} left to finish
                @endif
            </p>
        </div>
        <div class="ta-ring" role="img" aria-label="{{ $todayPct }}% of today's jobs done">
            <svg viewBox="0 0 76 76" aria-hidden="true">
                <circle class="track" cx="38" cy="38" r="33" />
                <circle class="bar" cx="38" cy="38" r="33" stroke-dasharray="{{ $ringLen }}" stroke-dashoffset="{{ $ringLen * (1 - $todayPct / 100) }}"
                    @if (! $todayPct) style="stroke: transparent" @endif />
            </svg>
            <b>{{ $todayPct }}%</b>
        </div>
    </div>
    <div class="ta-hero-actions">
        <a href="{{ route('technician.activities.select') }}" class="ta-pill"><x-ui-icon name="plus" stroke="2.2" /> New activity</a>
        <a href="{{ route('technician.jobs.find-unit') }}" class="ta-pill is-ghost"><x-ui-icon name="search" /> Find unit</a>
    </div>
</section>

{{-- This month --}}
<div class="ta-section">
    <h2>This month</h2>
    <a href="{{ route('technician.jobs.browse') }}">All jobs <x-ui-icon name="chevron-right" /></a>
</div>
<div class="ta-stats">
    <a href="{{ route('technician.jobs.browse', ['status' => 'pending']) }}" class="ta-stat" style="--c:#E08A00;">
        <strong>{{ $pendingCount }}</strong><span>To do</span>
    </a>
    <a href="{{ route('technician.jobs.browse', ['status' => 'in_progress']) }}" class="ta-stat" style="--c:var(--st-active);">
        <strong>{{ $inProgressCount }}</strong><span>Ongoing</span>
    </a>
    <a href="{{ route('technician.jobs.browse', ['status' => 'on_hold']) }}" class="ta-stat" style="--c:var(--ui-muted);">
        <strong>{{ $onHoldCount }}</strong><span>Saved</span>
    </a>
    <a href="{{ route('technician.jobs.browse', ['status' => 'completed']) }}" class="ta-stat" style="--c:var(--ui-green);">
        <strong>{{ $completedCount }}</strong><span>Done</span>
    </a>
</div>

{{-- Today's jobs as a timeline: the job in hand first, finished work last --}}
<div class="ta-section">
    <h2>Today's jobs</h2>
    <a href="{{ route('technician.schedule') }}">Schedule <x-ui-icon name="chevron-right" /></a>
</div>

@if ($todaysSchedule->isEmpty())
    <div class="ta-empty">
        <div class="ta-empty-icon"><x-ui-icon name="calendar" /></div>
        <strong>No jobs today</strong>
        <p>Tap + to start a new activity.</p>
    </div>
@else
    <ul class="ta-timeline">
        @foreach ($todaysSchedule as $job)
            @php
                [$rowState, $tagText] = $state[$job->status] ?? $state['pending'];
                $time = $job->check_out_time ?? $job->check_in_time;
            @endphp
            <li class="ta-tl is-{{ $rowState }}">
                <a href="{{ route('technician.activities.show', $job->id) }}" class="ta-tl-card">
                    <span class="ta-tl-icon"><x-ui-icon :name="$typeIcon[$job->job_type] ?? 'clipboard'" /></span>
                    <div class="ta-tl-main">
                        <div class="ta-tl-title">
                            {{ optional($job->unit)->identification_no ?? '—' }}
                            @if (optional($job->unit)->unit_number)<small>· {{ $job->unit->unit_number }}</small>@endif
                        </div>
                        <div class="ta-tl-sub">
                            {{ $typeLabel[$job->job_type] ?? ucfirst(str_replace('_', ' ', $job->job_type)) }}@if (optional($job->contract)->project_name) · {{ $job->contract->project_name }}@endif
                        </div>
                        @if ($job->isJoinableBy(auth()->id()))
                            <div class="ta-tl-note">{{ optional($job->technician)->name }} is on it — tap to join</div>
                        @endif
                    </div>
                    <div class="ta-tl-side">
                        <span class="ta-tag is-{{ $rowState }}">{{ $tagText }}</span>
                        @if ($time)<span class="ta-tl-time">{{ $time->format('g:i A') }}</span>@endif
                    </div>
                </a>
            </li>
        @endforeach
    </ul>
@endif

<script>
    // light / dark switch — the theme script remembers the choice
    document.getElementById('taTheme').addEventListener('click', function () {
        var html = document.documentElement;
        html.setAttribute('data-bs-theme', html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
    });
</script>
@endsection

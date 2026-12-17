@extends('layouts.technician', ['subtitle' => 'Schedule'])

@section('content')
    @php
        $typeLabel = ['ppm' => 'PPM', 'casual_job' => 'Casual Job', 'repair' => 'Repair', 'breakdown' => 'Breakdown'];
        $typeIcon = ['ppm' => 'calendar', 'casual_job' => 'briefcase', 'repair' => 'wrench', 'breakdown' => 'alert'];
        $todayLabel = now()->format('d M Y');
    @endphp

    <p class="ta-intro">Everything planned for you in {{ now()->format('F Y') }}.</p>

    @forelse ($jobs as $date => $dayJobs)
        @php
            try { $day = \Illuminate\Support\Carbon::parse($date); } catch (\Throwable $e) { $day = null; }
            $isToday = $day && $day->isToday();
        @endphp
        <div class="ta-group {{ $isToday ? 'is-today' : '' }}">
            {{ $isToday ? 'Today' : ($day ? $day->format('l, j M') : $date) }}
            <small>{{ $dayJobs->count() }} {{ $dayJobs->count() === 1 ? 'job' : 'jobs' }}</small>
        </div>
        <div class="ta-list">
            @foreach ($dayJobs as $job)
                @php $st = \App\Support\JobStatus::of($job); @endphp
                <a href="{{ route('technician.activities.show', $job->id) }}" class="ta-item {{ $st->class }}">
                    <span class="ta-tl-icon is-status"><x-ui-icon :name="$typeIcon[$job->job_type] ?? 'clipboard'" /></span>
                    <div class="ta-tl-main">
                        <div class="ta-tl-title">
                            {{ optional($job->unit)->identification_no ?? '—' }}
                            @if (optional($job->unit)->unit_number)<small>· {{ $job->unit->unit_number }}</small>@endif
                        </div>
                        <div class="ta-tl-sub">{{ $typeLabel[$job->job_type] ?? ucfirst(str_replace('_', ' ', $job->job_type)) }}@if (optional($job->contract)->project_name) · {{ $job->contract->project_name }}@endif</div>
                    </div>
                    <span class="ta-tag is-status">{{ $st->short }}</span>
                </a>
            @endforeach
        </div>
    @empty
        <div class="ta-empty">
            <div class="ta-empty-icon"><x-ui-icon name="calendar" /></div>
            <strong>Nothing planned</strong>
            <p>No jobs are scheduled for you this month.</p>
        </div>
    @endforelse
@endsection

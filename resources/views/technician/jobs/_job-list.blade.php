@php
    $typeLabel = ['ppm' => 'PPM', 'casual_job' => 'Casual Job', 'repair' => 'Repair', 'breakdown' => 'Breakdown'];
    $typeIcon = ['ppm' => 'calendar', 'casual_job' => 'briefcase', 'repair' => 'wrench', 'breakdown' => 'alert'];
    $statusTag = [
        'in_progress' => ['live', 'Ongoing'],
        'on_hold'     => ['hold', 'Saved'],
        'pending'     => ['todo', 'To do'],
        'completed'   => ['done', 'Done'],
    ];
@endphp

@if ($paginatedJobs->count())
    <div class="ta-list">
        @foreach ($paginatedJobs as $job)
            @php
                $isOverdue = $job->status === 'pending' && $job->scheduled_date->isPast() && ! $job->scheduled_date->isToday();
                [$tagClass, $tagText] = $isOverdue ? ['late', 'Overdue'] : ($statusTag[$job->status] ?? ['hold', ucfirst($job->status)]);
                $isLive = $job->status === 'in_progress';
            @endphp
            <a href="{{ route('technician.activities.show', $job->id) }}" class="ta-item">
                <span class="ta-tl-icon {{ $isLive ? 'is-accent' : '' }}"><x-ui-icon :name="$typeIcon[$job->job_type] ?? 'clipboard'" /></span>
                <div class="ta-tl-main">
                    <div class="ta-tl-title">
                        {{ optional($job->unit)->identification_no ?? 'Unassigned unit' }}
                        @if (optional($job->unit)->unit_number)<small>· {{ $job->unit->unit_number }}</small>@endif
                    </div>
                    <div class="ta-tl-sub">{{ optional($job->contract)->project_name ?? 'Unknown project' }}</div>
                    <div class="ta-meta">
                        <span>{{ $typeLabel[$job->job_type] ?? ucfirst(str_replace('_', ' ', $job->job_type)) }}</span>
                        <span>{{ $job->scheduled_date->format('D, j M') }}</span>
                        @if ($job->job_code)<span class="ta-code">{{ $job->job_code }}</span>@endif
                    </div>
                    @if ($job->isJoinableBy(auth()->id()))
                        <div class="ta-note">{{ optional($job->technician)->name }} is on this visit — tap to join</div>
                    @endif
                </div>
                <div class="ta-tl-side">
                    <span class="ta-tag is-{{ $isLive ? 'ongoing' : $tagClass }}">{{ $tagText }}</span>
                </div>
            </a>
        @endforeach
    </div>
@else
    @php
        $statusNames = ['pending' => 'to-do', 'in_progress' => 'ongoing', 'completed' => 'finished', 'on_hold' => 'saved'];
        $statusWord = $statusNames[request('status')] ?? null;
    @endphp
    <div class="ta-state">
        <x-ui-icon name="clipboard" />
        @if (request('unit_search'))
            <strong>No match</strong>
            No {{ $statusWord ? $statusWord . ' ' : '' }}jobs found for “{{ request('unit_search') }}” this month.
        @elseif ($statusWord)
            <strong>Nothing here</strong>
            No {{ $statusWord }} jobs this month.
        @else
            <strong>No jobs yet</strong>
            No jobs assigned to you this month.
        @endif
    </div>
@endif

@if ($paginatedJobs->hasPages())
    <div class="d-flex justify-content-center">
        {{ $paginatedJobs->onEachSide(1)->links() }}
    </div>
@endif

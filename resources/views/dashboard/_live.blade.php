{{-- Live Maintenance Activity — today's work. Re-rendered every minute via admin.dashboard.live --}}
@php
    $typeMeta = [
        'ppm'        => ['PPM', '#2E5AAC', 'clipboard'],
        'breakdown'  => ['Breakdown', '#D64545', 'alert'],
        'repair'     => ['Repair', '#7B4FD6', 'settings'],
        'casual_job' => ['Casual Job', '#E08A00', 'wrench'],
    ];
    $statusMeta = [
        'in_progress' => ['In Progress', 'db-st-progress'],
        'on_hold'     => ['Work Saved', 'db-st-hold'],
        'pending'     => ['Not Started', 'db-st-pending'],
        'completed'   => ['Completed', 'db-st-done'],
    ];
@endphp

<div class="db-live-stats">
    <div>
        <div class="db-live-label"><span class="db-dot" style="background: var(--ui-green);"></span> Active</div>
        <div class="db-live-num">{{ $live['active'] }}</div>
    </div>
    <div>
        <div class="db-live-label"><span class="db-dot" style="background: var(--ui-muted);"></span> Idle / Travel</div>
        <div class="db-live-num">{{ $live['idle'] }}
            @if (($live['on_leave'] ?? 0) > 0)
                <span class="db-leave-note" title="On approved leave today — not counted as working or idle">{{ $live['on_leave'] }} on leave</span>
            @endif
        </div>
    </div>
    @foreach ($typeMeta as $key => [$label, $color, $icon])
        <div>
            <div class="db-live-label"><span style="color: {{ $color }}; display:inline-flex;"><x-ui-icon :name="$icon" size="13" stroke="2.2" /></span> {{ $label }}</div>
            <div class="db-live-num">{{ $live['by_type'][$key] }}</div>
        </div>
    @endforeach
</div>

@if (collect($live['jobs'])->isEmpty())
    <div class="db-empty py-4"><span class="db-chip" style="color: var(--ui-muted);"><x-ui-icon name="activity" size="20" /></span><span>No maintenance activity yet today.</span></div>
@else
<div class="table-responsive">
    <table class="db-live-table">
        <thead>
            <tr>
                <th>Unit / Location</th>
                <th>Type</th>
                <th>Technician</th>
                <th>Status</th>
                <th>Started</th>
                <th>Duration</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($live['jobs'] as $job)
                @php
                    [$typeLabel, $typeColor, $typeIcon] = $typeMeta[$job->job_type] ?? [ucfirst($job->job_type), '#8792a2', 'clipboard'];
                    [$statusLabel, $statusClass] = $statusMeta[$job->status] ?? [ucfirst($job->status), 'db-st-pending'];
                    $end = $job->check_out_time ?? now();
                    $minutes = $job->check_in_time ? (int) $job->check_in_time->diffInMinutes($end) : null;
                    $detailUrl = in_array($job->job_type, ['breakdown', 'repair', 'casual_job'])
                        ? route('admin.job-types.show', $job->id)
                        : route('admin.tracking.show', $job->id);
                @endphp
                <tr class="{{ $job->status === 'completed' ? 'db-row-done' : '' }}">
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="db-unit-ic" style="color: {{ $typeColor }};"><x-ui-icon :name="$typeIcon" size="16" /></span>
                            <div class="min-w-0">
                                <div class="db-unit-name">
                                    {{ optional($job->unit)->identification_no ?? '—' }}
                                    @if (optional($job->unit)->unit_number)<span class="db-sub fw-normal">· {{ $job->unit->unit_number }}</span>@endif
                                </div>
                                <div class="db-sub text-truncate" style="max-width: 170px;">{{ optional($job->contract)->project_name }}{{ optional($job->contract)->location ? ' — ' . $job->contract->location : '' }}</div>
                            </div>
                        </div>
                    </td>
                    <td><span class="db-type-pill ui-tint" style="--c: {{ $typeColor }};">{{ $typeLabel }}</span></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ user_avatar(optional($job->technician)->image_path, optional($job->technician)->name) }}" class="db-avatar" alt="">
                            <span>{{ optional($job->technician)->name ?? 'Unassigned' }}</span>
                        </div>
                    </td>
                    <td><span class="db-status {{ $statusClass }}">{{ $statusLabel }}</span></td>
                    <td class="text-nowrap">{{ $job->check_in_time?->format('h:i A') ?? '—' }}</td>
                    <td class="text-nowrap">{{ $minutes === null ? '—' : intdiv($minutes, 60) . 'h ' . ($minutes % 60) . 'm' }}</td>
                    <td class="text-end"><a href="{{ $detailUrl }}" class="db-row-link" aria-label="Open job"><x-ui-icon name="chevron-right" size="18" /></a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@php $idleRows = collect($live['idle_rows'] ?? []); @endphp
<div class="db-idle-head">
    <div>
        <div class="db-idle-title"><x-ui-icon name="truck" size="16" /> Idle / Travel Time today</div>
        <div class="db-sub">Time between one job and the next. Before the first job and after the last job is not counted.</div>
    </div>
    <div class="db-idle-side">
        <div class="db-idle-total">{{ \App\Services\IdleTimeCalculator::format((int) ($live['idle_total'] ?? 0)) }}</div>
        <a href="{{ route('admin.idle-time.index') }}" class="db-sub">Full report →</a>
    </div>
</div>
@if ($idleRows->isEmpty())
    <div class="db-empty py-4"><span>No technician has started work yet today.</span></div>
@else
<div class="table-responsive">
    <table class="db-live-table db-idle-table">
        <thead>
            <tr>
                <th>Technician</th>
                <th class="text-center">Jobs</th>
                <th>Working</th>
                <th>Idle / Travel</th>
                <th>Between jobs</th>
                <th>Now</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($idleRows->take(8) as $row)
                <tr class="{{ $row['on_leave'] ? 'db-row-leave' : '' }}">
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ user_avatar(optional($row['technician'])->image_path, optional($row['technician'])->name) }}" class="db-avatar" alt="">
                            <span>{{ optional($row['technician'])->name ?? '—' }}</span>
                        </div>
                    </td>
                    <td class="text-center">{{ $row['jobs'] }}</td>
                    <td class="text-nowrap">{{ $row['on_leave'] && ! $row['jobs'] ? '—' : \App\Services\IdleTimeCalculator::format($row['worked_min']) }}</td>
                    <td class="text-nowrap fw-semibold" style="color: {{ $row['idle_min'] >= 60 ? 'var(--ui-amber)' : 'var(--ui-text)' }};">
                        {{ $row['on_leave'] && ! $row['jobs'] ? '—' : \App\Services\IdleTimeCalculator::format($row['idle_min']) }}
                    </td>
                    <td>
                        @forelse ($row['gaps'] as $gap)
                            <span class="db-gap">{{ $gap['from']->format('h:i A') }}–{{ $gap['to']->format('h:i A') }} · {{ \App\Services\IdleTimeCalculator::format($gap['minutes']) }}</span>
                        @empty
                            <span class="db-sub">—</span>
                        @endforelse
                    </td>
                    <td class="text-nowrap">
                        @php $state = $row['now']; @endphp
                        @if ($row['on_leave'])
                            <span class="db-status db-st-leave">On leave</span>
                        @elseif (($state['type'] ?? null) === 'working')
                            <span class="db-status db-st-progress">{{ $state['label'] }}</span>
                        @elseif ($state)
                            <span class="db-status db-st-pending">Idle since {{ optional($state['since'])->format('h:i A') }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<div class="db-sub text-end mt-3">Updated {{ $live['updated_at']->format('h:i A') }} · refreshes every minute</div>

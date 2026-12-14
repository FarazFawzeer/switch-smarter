<style>
    .jt-card { border: none; border-radius: 14px; box-shadow: 0 1px 3px rgba(15,42,67,0.06); }
    .jt-stat-icon { width: 46px; height: 46px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
    .jt-table { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 13px; }
    .jt-table thead th { background: var(--ui-raised); color: var(--ui-text-2); font-weight: 600; padding: 10px 12px; border-bottom: 1px solid var(--ui-border); white-space: nowrap; }
    .jt-table tbody td { padding: 10px 12px; border-bottom: 1px solid var(--ui-border); vertical-align: middle; }
    .jt-table tbody tr:hover { background: var(--ui-raised); }
    .jt-pill { display: inline-block; padding: 4px 12px; border-radius: 6px; font-size: 11px; font-weight: 700; color: #fff; }
    .jt-month-select { font-weight: 700; font-size: 14px; }
</style>

{{-- Month/Year selector --}}
<div class="card jt-card mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route($routeName) }}" id="monthForm" class="d-flex align-items-center gap-2 flex-wrap">
            <iconify-icon icon="solar:calendar-mark-outline" style="font-size: 20px; color:var(--ui-accent);"></iconify-icon>
            <select name="month" class="form-select form-select-sm jt-month-select filter-auto" style="width: 150px;">
                @foreach($monthOptions as $num => $name)
                    <option value="{{ $num }}" {{ $month == $num ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
            <select name="year" class="form-select form-select-sm jt-month-select filter-auto" style="width: 110px;">
                @foreach($yearOptions as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
            @if($searchAllMonths)
                <span class="small fw-semibold" style="color:var(--ui-accent);">
                    Showing matches from all months — clear the column filters to go back to {{ \Illuminate\Support\Carbon::create()->month($month)->format('F') }} {{ $year }}.
                </span>
            @else
                <span class="text-muted small">Showing {{ strtolower($label) }} records reported this month.</span>
            @endif
        </form>
    </div>
</div>

{{-- Summary --}}
<div class="row g-3 mb-3 ss-stats-6">
    <div class="col-6 col-md-4">
        <div class="card jt-card">
            <div class="card-body d-flex align-items-center gap-2">
                <div class="jt-stat-icon" style="background: var(--ui-accent-soft); color:var(--ui-accent);">
                    <iconify-icon icon="solar:clipboard-list-outline"></iconify-icon>
                </div>
                <div>
                    <div class="fw-bold fs-20">{{ $summary->total ?? 0 }}</div>
                    <div class="small text-muted">Total</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card jt-card">
            <div class="card-body d-flex align-items-center gap-2">
                <div class="jt-stat-icon" style="background: rgba(46,158,91,0.10); color:#2E9E5B;">
                    <iconify-icon icon="solar:check-circle-outline"></iconify-icon>
                </div>
                <div>
                    <div class="fw-bold fs-20">{{ $summary->completed ?? 0 }}</div>
                    <div class="small text-muted">Completed</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card jt-card">
            <div class="card-body d-flex align-items-center gap-2">
                <div class="jt-stat-icon" style="background: rgba(23,162,184,0.10); color:#17A2B8;">
                    <iconify-icon icon="solar:hourglass-outline"></iconify-icon>
                </div>
                <div>
                    <div class="fw-bold fs-20">{{ $summary->in_progress ?? 0 }}</div>
                    <div class="small text-muted">In Progress</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card jt-card">
            <div class="card-body d-flex align-items-center gap-2">
                <div class="jt-stat-icon" style="background: rgba(240,162,2,0.10); color:#F0A202;">
                    <iconify-icon icon="solar:clock-circle-outline"></iconify-icon>
                </div>
                <div>
                    <div class="fw-bold fs-20">{{ $summary->pending ?? 0 }}</div>
                    <div class="small text-muted">Pending</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card jt-card">
            <div class="card-body d-flex align-items-center gap-2">
                <div class="jt-stat-icon" style="background: rgba(214,69,69,0.10); color:#D64545;">
                    <iconify-icon icon="solar:danger-triangle-outline"></iconify-icon>
                </div>
                <div>
                    <div class="fw-bold fs-20">{{ $summary->overdue ?? 0 }}</div>
                    <div class="small text-muted">Overdue</div>
                </div>
            </div>
        </div>
    </div>
    @if($jobType === 'casual_job')
        <div class="col-6 col-md-4">
            <div class="card jt-card">
                <div class="card-body d-flex align-items-center gap-2">
                    <div class="jt-stat-icon" style="background: var(--ui-accent-soft); color:var(--ui-accent);">
                        <iconify-icon icon="solar:dollar-outline"></iconify-icon>
                    </div>
                    <div>
                        <div class="fw-bold fs-20">{{ number_format($summary->total_cost ?? 0, 2) }}</div>
                        <div class="small text-muted">Total Cost</div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="col-6 col-md-4">
            <div class="card jt-card">
                <div class="card-body d-flex align-items-center gap-2">
                    <div class="jt-stat-icon" style="background: rgba(135,146,162,0.10); color:#8792a2;">
                        <iconify-icon icon="solar:pause-circle-outline"></iconify-icon>
                    </div>
                    <div>
                        <div class="fw-bold fs-20">{{ $summary->on_hold ?? 0 }}</div>
                        <div class="small text-muted">Work Saved</div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

{{-- Filters live in the column headings; this form just carries them --}}
@php
    $statusOptions = ['completed' => 'Completed', 'in_progress' => 'In Progress', 'pending' => 'Pending', 'overdue' => 'Overdue', 'on_hold' => 'Work Saved'];
    $engineerOptions = $engineers->pluck('name', 'id')->all();
    $technicianOptions = $technicians->mapWithKeys(fn ($t) => [$t->id => $t->name . ($t->employee_id ? ' (' . $t->employee_id . ')' : '')])->all();
    $routeOptions = $routes->pluck('route_no', 'id')->all();
    $causeOptions = array_combine(\App\Http\Controllers\Technician\TechnicianJobController::BREAKDOWN_CAUSES, \App\Http\Controllers\Technician\TechnicianJobController::BREAKDOWN_CAUSES);
@endphp
<form method="GET" action="{{ route($routeName) }}" id="filterForm">
    <input type="hidden" name="month" value="{{ $month }}">
    <input type="hidden" name="year" value="{{ $year }}">
    @foreach (['sort', 'dir'] as $keep)
        @if (request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif
    @endforeach
</form>

<x-active-filters :keep="['month', 'year']" :filters="[
    'search' => 'Search',
    'job_no' => 'Job No',
    'project' => 'Project',
    'unit' => 'Unit',
    'cause' => ['Cause', $causeOptions],
    'route_id' => ['Route', $routeOptions],
    'engineer_id' => ['Engineer', $engineerOptions],
    'technician_id' => ['Technician', $technicianOptions],
    'date_from' => 'From',
    'date_to' => 'To',
    'details' => 'Details',
    'status' => ['Status', $statusOptions],
]" />

{{-- Job list --}}
<div class="card jt-card">
<style>
    .jt-row-open td { background: rgba(23, 162, 184, 0.08) !important; }
    .jt-row-open td:first-child { box-shadow: inset 4px 0 0 #17A2B8; }
    .jt-row-saved td { background: rgba(122, 111, 208, 0.09) !important; }
    .jt-row-saved td:first-child { box-shadow: inset 4px 0 0 #7A6FD0; }
    .jt-legend { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; color: var(--ss-text-2, #56606f); margin: 0 0 8px; }
    .jt-legend span::before { content: ''; display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; background: var(--c); }
</style>
<div class="jt-legend">
    <span style="--c: #17A2B8;">In progress — still open on the technician's phone</span>
    <span style="--c: #7A6FD0;">Work saved — not closed yet (close it from Timesheets)</span>
</div>
    <div class="table-responsive">
        <table class="jt-table">
            <thead>
                <tr>
                    <th><x-th-filter label="Job No" name="job_no" placeholder="e.g. BD-2026-00003" /></th>
                    <th><x-th-filter label="Project" name="project" /></th>
                    <th><x-th-filter label="Unit" name="unit" placeholder="Unit ID or unit no" /></th>
                    @if($jobType === 'breakdown')
                        <th><x-th-filter label="Cause of Breakdown" name="cause" type="select" :options="$causeOptions" /></th>
                    @endif
                    <th><x-th-filter label="Route" name="route_id" type="select" :options="$routeOptions" /></th>
                    <th><x-th-filter label="Engineer" name="engineer_id" type="select" :options="$engineerOptions" /></th>
                    <th><x-th-filter label="Technician(s)" name="technician_id" type="select" :options="$technicianOptions" /></th>
                    <th><x-th-filter label="Reported Date" type="daterange" from="date_from" to="date_to" sort="date" /></th>
                    @if($jobType === 'casual_job')
                        <th>Cost</th>
                    @endif
                    <th><x-th-filter :label="$label . ' Details'" name="details" /></th>
                    <th><x-th-filter label="Status" name="status" type="select" :options="$statusOptions" /></th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jobs as $job)
                    @php
                        $isOverdue = in_array($job->status, ['pending', 'overdue']) && $job->scheduled_date->isPast();
                        $statusMap = [
                            'completed' => ['Completed', '#2E9E5B'],
                            'in_progress' => ['In Progress', '#17A2B8'],
                            'pending' => ['Pending', '#F0A202'],
                            'on_hold' => ['Work Saved', '#7A6FD0'],
                        ];
                        [$statusLabel, $statusColor] = $isOverdue ? ['Overdue', '#D64545'] : ($statusMap[$job->status] ?? [ucfirst($job->status), '#8792a2']);
                        // Rev 9: not closed yet → coloured row (in progress = still open on the phone, saved = waiting for the office to close)
                        $openRowClass = $job->status === 'in_progress' ? 'jt-row-open' : ($job->status === 'on_hold' ? 'jt-row-saved' : '');
                    @endphp
                    <tr class="{{ $openRowClass }}">
                        <td class="text-nowrap">
                            <a href="{{ route('admin.job-types.show', $job->id) }}" class="fw-semibold text-decoration-none">
                                {{ $job->job_code ?? '—' }}
                            </a>
                            @if($job->repair_job_no)
                                <div class="text-muted" style="font-size:11px;">Ref: {{ $job->repair_job_no }}</div>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.contracts.show', $job->contract_id) }}" class="fw-semibold text-dark text-decoration-none">
                                {{ optional($job->contract)->project_name ?? '—' }}
                            </a>
                            <div class="text-muted" style="font-size:12px;">{{ optional($job->contract)->location }}</div>
                        </td>
                        <td class="fw-semibold">
                            {{ optional($job->unit)->identification_no ?? '—' }}
                            @if(optional($job->unit)->unit_number)
                                <span class="text-muted fw-normal">({{ $job->unit->unit_number }})</span>
                            @endif
                            @if(optional($job->unit)->operational_status === 'shutdown')
                                <div><span class="badge bg-danger">SHUTDOWN</span></div>
                            @endif
                        </td>
                        @if($jobType === 'breakdown')
                            @php $cause = $job->breakdown_cause ?: $job->helpers->pluck('breakdown_cause')->filter()->first(); @endphp
                            <td>
                                @if($cause)
                                    <span class="fw-semibold">{{ $cause }}</span>
                                @else
                                    <span class="text-muted">Not recorded yet</span>
                                @endif
                            </td>
                        @endif
                        <td>{{ optional(optional($job->contract)->route)->route_no ?? '—' }}</td>
                        <td>{{ optional(optional($job->contract)->engineer)->name ?? '—' }}</td>
                        <td>
                            {{ optional($job->technician)->name ?? 'Unassigned' }}
                            @if($job->helpers->isNotEmpty())
                                <div class="text-muted" style="font-size:11px;">
                                    + {{ $job->helpers->pluck('technician.name')->filter()->implode(', ') }}
                                </div>
                            @endif
                        </td>
                        <td>{{ $job->scheduled_date->format('d M Y') }}</td>
                        @if($jobType === 'casual_job')
                            <td>{{ $job->cost ? number_format($job->cost, 2) : '—' }}</td>
                        @endif
                        <td style="max-width: 220px;">
                            <span class="text-truncate d-inline-block" style="max-width: 220px;" title="{{ $job->description }}">
                                {{ $job->description ?? '—' }}
                            </span>
                        </td>
                        <td><span class="jt-pill ui-tint" style="--c: {{ $statusColor }};">{{ $statusLabel }}</span></td>
                        <td class="text-center text-nowrap">
                            <a href="{{ route('admin.job-types.show', $job->id) }}" class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $jobType === 'repair' ? 10 : 11 }}" class="text-center text-muted py-5">
                            <iconify-icon icon="solar:clipboard-list-outline" style="font-size: 32px; opacity: 0.4;"></iconify-icon>
                            <p class="mb-0 mt-2">
                                @if($searchAllMonths)
                                    No {{ strtolower($label) }} record matches these filters in any month.
                                @else
                                    No {{ strtolower($label) }} records found for this month with the current filters.
                                @endif
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="d-flex justify-content-end mt-2">
    {{ $jobs->links() }}
</div>

@include('admin.partials.timesheet-adjust-script')

<script>
    document.querySelectorAll('.filter-auto').forEach(select => {
        select.addEventListener('change', function() {
            const isMonthOrYear = select.name === 'month' || select.name === 'year';
            document.getElementById(isMonthOrYear ? 'monthForm' : 'filterForm').submit();
        });
    });

</script>
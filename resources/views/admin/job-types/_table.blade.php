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

<x-page-head parent="Work Orders" :title="$label"
    :sub="$searchAllMonths ? 'Showing matches from all months. Clear the filters to go back to one month' : ($jobType === 'casual_job' ? 'Casual jobs' : $label . ' jobs') . ' reported this month'" :export="true">
    <x-month-nav :route="$routeName" :month="$month" :year="$year" :months="$monthOptions" :years="$yearOptions" />
    @if ($jobType === 'casual_job')
        <x-slot:action>
            <a href="{{ route('admin.job-types.casual-job.create') }}" class="btn btn-sm btn-primary"><x-ui-icon name="plus" size="15" stroke="2.2" /> New Casual Job</a>
        </x-slot:action>
    @endif
</x-page-head>

@php
    // every figure doubles as a one-click filter of the list below (click again = show all)
    $byStatus = fn (string $key) => request()->fullUrlWithQuery(['status' => request('status') === $key ? null : $key, 'page' => null]);
    $isOn = fn (string $key) => request('status') === $key;
@endphp
<x-stats :items="[
    ['label' => 'Total', 'value' => number_format($summary->total ?? 0), 'icon' => 'clipboard', 'tone' => 'accent', 'url' => request()->fullUrlWithQuery(['status' => null, 'page' => null]), 'title' => 'Show all'],
    ['label' => 'Completed', 'value' => number_format($summary->completed ?? 0), 'icon' => 'check-circle', 'status' => 'completed', 'url' => $byStatus('completed'), 'active' => $isOn('completed')],
    ['label' => 'In Progress', 'value' => number_format($summary->in_progress ?? 0), 'icon' => 'activity', 'status' => 'in_progress', 'url' => $byStatus('in_progress'), 'active' => $isOn('in_progress')],
    ['label' => 'Pending', 'value' => number_format($summary->pending ?? 0), 'icon' => 'clock', 'status' => 'pending', 'url' => $byStatus('pending'), 'active' => $isOn('pending')],
    ['label' => 'Overdue', 'value' => number_format($summary->overdue ?? 0), 'icon' => 'alert', 'status' => 'overdue', 'url' => $byStatus('overdue'), 'active' => $isOn('overdue')],
    $jobType === 'casual_job'
        ? ['label' => 'Total Cost', 'value' => number_format($summary->total_cost ?? 0, 2), 'unit' => 'QAR', 'icon' => 'briefcase', 'tone' => 'accent']
        : ['label' => 'Work Saved', 'value' => number_format($summary->on_hold ?? 0), 'icon' => 'pause-circle', 'status' => 'on_hold', 'url' => $byStatus('on_hold'), 'active' => $isOn('on_hold')],
]" />

{{-- Filters live in the column headings; this form just carries them --}}
@php
    $statusOptions = ['open' => 'Open (all months)', 'completed' => 'Completed', 'in_progress' => 'In Progress', 'pending' => 'Pending', 'overdue' => 'Overdue', 'on_hold' => 'Work Saved'];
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
    .jt-row-open td { background: color-mix(in srgb, var(--st-active) 7%, transparent) !important; }
    .jt-row-open td:first-child { box-shadow: inset 3px 0 0 var(--st-active); }
    .jt-row-saved td { background: color-mix(in srgb, var(--st-saved) 7%, transparent) !important; }
    .jt-row-saved td:first-child { box-shadow: inset 3px 0 0 var(--st-saved); }
    .jt-legend { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; color: var(--ss-text-2, #56606f); margin: 0 0 8px; }
    .jt-legend span::before { content: ''; display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; background: var(--c); }
</style>
<div class="jt-legend">
    <span class="st-active">In progress — still open on the technician's phone</span>
    <span class="st-saved">Work saved — not closed yet (close it from Timesheets)</span>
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
                        <td><x-job-status :job="$job" /></td>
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
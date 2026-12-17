@extends('layouts.vertical', ['subtitle' => 'Monthly Maintenance'])

@section('content')
    <x-page-head parent="Maintenance" title="Monthly Maintenance" sub="Maintenance scheduled for this month across all contracts" :export="true">
        <x-month-nav route="admin.monthly-maintenance.index" :month="$month" :year="$year" :months="$monthOptions" :years="$yearOptions" />
    </x-page-head>

    <style>
        .mm-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 42, 67, 0.06);
        }

        .mm-stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .mm-table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            font-size: 13px;
        }

        .mm-table thead th {
            background: var(--ui-raised);
            color: var(--ui-text-2);
            font-weight: 600;
            padding: 10px 12px;
            border-bottom: 1px solid var(--ui-border);
            white-space: nowrap;
        }

        .mm-table tbody td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--ui-border);
            vertical-align: middle;
        }

        .mm-table tbody tr:hover {
            background: var(--ui-raised);
        }

        .mm-pill {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            color: #fff;
        }

        .mm-month-select {
            font-weight: 700;
            font-size: 14px;
        }
    </style>

    @php
        // every figure doubles as a one-click filter of the list below (click again = show all)
        $byStatus = fn (string $key) => request()->fullUrlWithQuery(['status' => request('status') === $key ? null : $key, 'page' => null]);
        $isOn = fn (string $key) => request('status') === $key;
        $total = (int) ($summary->total ?? 0);
        $donePct = $total > 0 ? (int) round(($summary->completed ?? 0) / $total * 100) : 0;
    @endphp
    <x-stats :items="[
        ['label' => 'Total PPMs', 'value' => number_format($total), 'icon' => 'clipboard', 'tone' => 'accent', 'url' => request()->fullUrlWithQuery(['status' => null, 'page' => null]), 'title' => 'Show all',
            'note' => is_null($summary->not_scheduled) ? 'units assigned' : $summary->not_scheduled . ' not scheduled'],
        ['label' => 'Completed', 'value' => number_format($summary->completed ?? 0), 'icon' => 'check-circle', 'status' => 'completed', 'url' => $byStatus('completed'), 'active' => $isOn('completed')],
        ['label' => 'In Progress', 'value' => number_format($summary->in_progress ?? 0), 'icon' => 'activity', 'status' => 'in_progress', 'url' => $byStatus('in_progress'), 'active' => $isOn('in_progress')],
        ['label' => 'Pending', 'value' => number_format($summary->pending ?? 0), 'icon' => 'clock', 'status' => 'pending', 'url' => $byStatus('pending'), 'active' => $isOn('pending')],
        ['label' => 'Overdue', 'value' => number_format($summary->overdue ?? 0), 'icon' => 'alert', 'status' => 'overdue', 'url' => $byStatus('overdue'), 'active' => $isOn('overdue')],
        ['label' => 'Completion', 'value' => $donePct . '%', 'icon' => 'pie', 'tone' => 'green', 'bar' => $donePct],
    ]" />

    {{-- Filters live in the column headings; this form just carries them --}}
    @php
        $statusOptions = ['completed' => 'Completed', 'in_progress' => 'In Progress', 'pending' => 'Pending', 'overdue' => 'Overdue'];
        $engineerOptions = $engineers->pluck('name', 'id')->all();
        $technicianOptions = $technicians->mapWithKeys(fn ($t) => [$t->id => $t->name . ($t->employee_id ? ' (' . $t->employee_id . ')' : '')])->all();
        $routeOptions = $routes->pluck('route_no', 'id')->all();
    @endphp
    <form method="GET" action="{{ route('admin.monthly-maintenance.index') }}" id="filterForm">
        <input type="hidden" name="month" value="{{ $month }}">
        <input type="hidden" name="year" value="{{ $year }}">
        @foreach (['sort', 'dir'] as $keep)
            @if (request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif
        @endforeach
    </form>

    <x-active-filters :keep="['month', 'year']" :filters="[
        'search' => 'Search',
        'project' => 'Project',
        'unit' => 'Unit',
        'route_id' => ['Route', $routeOptions],
        'engineer_id' => ['Engineer', $engineerOptions],
        'technician_id' => ['Technician', $technicianOptions],
        'date_from' => 'From',
        'date_to' => 'To',
        'status' => ['Status', $statusOptions],
    ]" />

    {{-- Job list --}}
    <div class="card mm-card">
        <div class="table-responsive">
            <table class="mm-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th><x-th-filter label="Project" name="project" sort="project" /></th>
                        <th><x-th-filter label="Unit" name="unit" sort="unit" placeholder="Unit ID or unit no" /></th>
                        <th><x-th-filter label="Route" name="route_id" type="select" :options="$routeOptions" /></th>
                        <th><x-th-filter label="Engineer" name="engineer_id" type="select" :options="$engineerOptions" /></th>
                        <th><x-th-filter label="Technician" name="technician_id" type="select" :options="$technicianOptions" /></th>
                        <th><x-th-filter label="Scheduled Date" type="daterange" from="date_from" to="date_to" sort="date" /></th>
                        <th><x-th-filter label="Status" name="status" type="select" :options="$statusOptions" /></th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobs as $job)
                        <tr>
                            <td>{{ $jobs->firstItem() + $loop->index }}</td>
                            <td>
                                <a href="{{ route('admin.contracts.show', $job->contract_id) }}"
                                    class="fw-semibold text-dark text-decoration-none">
                                    {{ optional($job->contract)->project_name ?? '—' }}
                                </a>
                                <div class="text-muted" style="font-size:12px;">{{ optional($job->contract)->location }}
                                </div>
                            </td>
                            <td class="fw-semibold">
                                {{ optional($job->unit)->identification_no ?? '—' }}
                                @if (optional($job->unit)->unit_number)
                                    <span class="text-muted fw-normal">({{ $job->unit->unit_number }})</span>
                                @endif
                            </td>
                            <td>{{ optional(optional($job->contract)->route)->route_no ?? '—' }}</td>
                            <td>{{ optional(optional($job->contract)->engineer)->name ?? '—' }}</td>
                            <td>{{ $job->technicianLabel() }}</td>
                            <td>
                                {{ $job->scheduled_date->format('d M Y') }}
                                @foreach ($visitWarnings[$job->id] ?? [] as $warning)
                                    <div class="visit-warn" title="The date is kept — reschedule if needed"><x-ui-icon name="alert" size="12" stroke="2.4" /> {{ $warning }}</div>
                                @endforeach
                            </td>
                            <td><x-job-status :job="$job" />
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('admin.scheduling.show', $job->contract_id) }}?unit_id={{ $job->elevator_unit_id }}"
                                    class="btn btn-sm btn-outline-primary">
                                    View
                                </a>
                                <x-mark-complete-btn :job="$job" />
                                @if ($job->check_in_time)<x-change-unit-btn :job="$job" />@endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <iconify-icon icon="solar:calendar-mark-outline"
                                    style="font-size: 32px; opacity: 0.4;"></iconify-icon>
                                <p class="mb-0 mt-2">No PPM visits found for this month with the current filters.</p>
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
                // Month/Year selectors submit their own dedicated form; everything else submits the filter form
                const isMonthOrYear = select.name === 'month' || select.name === 'year';
                document.getElementById(isMonthOrYear ? 'monthForm' : 'filterForm').submit();
            });
        });

</script>
@endsection

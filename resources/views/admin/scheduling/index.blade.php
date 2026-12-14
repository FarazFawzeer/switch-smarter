@extends('layouts.vertical', ['subtitle' => 'PPM Scheduling'])

@section('content')
    @include('layouts.partials.page-title', ['title' => 'Scheduling', 'subtitle' => 'PPM Scheduling', 'export' => true])

    <style>
        .sc-card { border: none; border-radius: 14px; box-shadow: 0 1px 3px rgba(15,42,67,0.06); }
        .sc-intro { background: var(--ui-raised); border-radius: 12px; padding: 14px 18px; margin-bottom: 20px; font-size: 13px; color: var(--ui-text-2); display: flex; align-items: flex-start; gap: 10px; }
        .sc-list-table { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 13px; }
        .sc-list-table thead th { background: var(--ui-raised); color: var(--ui-text-2); font-weight: 600; padding: 10px 12px; border-bottom: 1px solid var(--ui-border); white-space: nowrap; }
        .sc-list-table tbody td { padding: 12px; border-bottom: 1px solid var(--ui-border); vertical-align: middle; }
        .sc-list-table tbody tr:hover { background: var(--ui-raised); }
        .sc-pill { display: inline-block; padding: 4px 12px; border-radius: 6px; font-size: 11px; font-weight: 700; min-width: 90px; text-align: center; }
        .sc-pill.scheduled { background: #2E9E5B; color: #fff; }
        .sc-pill.pending { background: #F0A202; color: #fff; }
        .sc-badge-renewed { background: rgba(23,162,184,0.10); color: #17A2B8; font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 5px; margin-left: 6px; }

        /* Row actions: equal-height buttons, centred in the cell */
        .sc-act-group { display: inline-flex; align-items: center; gap: 6px; }
        .sc-act-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 5px;
            height: 32px; border-radius: 8px; font-size: 12.5px; font-weight: 600;
            text-decoration: none; white-space: nowrap; transition: all .15s ease;
        }
        .sc-act-btn iconify-icon { font-size: 15px; }
        .sc-act-btn.view { width: 78px; color: var(--ui-accent); background: var(--ui-surface); border: 1px solid var(--ui-border-strong); }
        .sc-act-btn.view:hover { background: var(--ui-accent-soft); border-color: var(--ui-accent); }
        .sc-act-btn.schedule { width: 106px; color: #fff; background: var(--ui-accent); border: 1px solid var(--ui-accent); }
        .sc-act-btn.schedule:hover { background: #1F4590; border-color: #1F4590; color: #fff; }

        .sc-view-toggle { border: 1px solid var(--ui-border); border-radius: 8px; overflow: hidden; }
        .sc-view-toggle a { padding: 6px 14px; font-size: 13px; color: var(--ui-text-2); text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .sc-view-toggle a.active { background: var(--ui-accent); color: #fff; }

        /* Calendar */
        .sc-cal-card { border: none; border-radius: 14px; box-shadow: 0 1px 3px rgba(15,42,67,0.06); overflow: hidden; }
        .sc-cal-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); }
        /* phones / small tablets: the month grid keeps a readable size and scrolls sideways inside its card */
        @media (max-width: 991.98px) {
            *:has(> .sc-cal-grid) { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .sc-toolbar { width: 100%; }
            .sc-toolbar > select { flex: 1 1 140px; width: auto !important; }
            .sc-cal-grid { min-width: 760px; }
        }
        .sc-cal-head { background: var(--ui-raised); color: var(--ui-text-2); font-weight: 700; font-size: 12px; text-align: center; padding: 10px 0; }
        .sc-cal-day { min-height: 110px; border-right: 1px solid var(--ui-border); border-bottom: 1px solid var(--ui-border); padding: 6px; position: relative; }
        .sc-cal-day.out-month { background: var(--ui-raised); }
        .sc-cal-day.out-month .sc-cal-daynum { color: var(--ui-faint); }
        .sc-cal-daynum { font-size: 12px; color: var(--ui-text-2); font-weight: 600; margin-bottom: 4px; display: inline-block; }
        .sc-cal-daynum.today { background: var(--ui-accent); color: #fff; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        .sc-cal-pill {
            display: block; font-size: 10px; font-weight: 600; padding: 2px 6px; border-radius: 4px;
            margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-decoration: none;
        }
        .sc-cal-more { font-size: 10px; color: var(--ui-muted); padding-left: 4px; }
    </style>

    <div class="sc-intro">
        <iconify-icon icon="solar:info-circle-outline" style="font-size: 18px; flex-shrink:0;"></iconify-icon>
        <div>
            Click <strong>Schedule PPM</strong> and pick the first visit date — the PPM technicians of the project's route (set in Team) do the visits.
            The visit then repeats every month automatically until the contract ends.
        </div>
    </div>

    {{-- View toggle + month selector (calendar) --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        @if($view === 'calendar')
            <form method="GET" action="{{ route('admin.scheduling.index') }}" id="calMonthForm" class="d-flex align-items-center gap-2">
                <input type="hidden" name="view" value="calendar">
                <select name="month" class="form-select form-select-sm filter-auto" style="width: 140px;">
                    @foreach($monthOptions as $num => $name)
                        <option value="{{ $num }}" {{ $month == $num ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
                <select name="year" class="form-select form-select-sm filter-auto" style="width: 100px;">
                    @foreach($yearOptions as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
        @else
            <div></div>
        @endif

        <div class="d-flex align-items-center gap-2 flex-wrap sc-toolbar">
            <div class="sc-view-toggle d-flex">
                <a href="{{ route('admin.scheduling.index', ['view' => 'calendar']) }}" class="{{ $view === 'calendar' ? 'active' : '' }}">
                    <iconify-icon icon="solar:calendar-outline"></iconify-icon> Calendar View
                </a>
                <a href="{{ route('admin.scheduling.index', ['view' => 'list']) }}" class="{{ $view === 'list' ? 'active' : '' }}">
                    <iconify-icon icon="solar:list-outline"></iconify-icon> List View
                </a>
            </div>

            @if($view === 'calendar')
                <select name="route_id" form="calMonthForm" class="form-select form-select-sm filter-auto" style="width: 150px;">
                    <option value="all" {{ in_array(request('route_id'), [null, '', 'all'], true) ? 'selected' : '' }}>All routes</option>
                    @foreach($routes as $route)
                        <option value="{{ $route->id }}" {{ request('route_id') == $route->id ? 'selected' : '' }}>{{ $route->route_no }}</option>
                    @endforeach
                </select>
                <select name="supervisor_id" form="calMonthForm" class="form-select form-select-sm filter-auto" style="width: 170px;">
                    <option value="">All Supervisors</option>
                    @foreach($supervisors as $supervisor)
                        <option value="{{ $supervisor->id }}" {{ request('supervisor_id') == $supervisor->id ? 'selected' : '' }}>{{ $supervisor->name }}</option>
                    @endforeach
                </select>
                <select name="technician_id" form="calMonthForm" class="form-select form-select-sm filter-auto" style="width: 170px;">
                    <option value="">All Technicians</option>
                    @foreach($technicians as $technician)
                        <option value="{{ $technician->id }}" {{ request('technician_id') == $technician->id ? 'selected' : '' }}>{{ $technician->name }}</option>
                    @endforeach
                </select>
            @endif
        </div>
    </div>


    {{-- Route first: scheduling tasks only show for the selected route --}}
    @if ($needsRoute)
        <div class="card sc-card">
            <div class="card-body text-center py-5">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:56px;height:56px;border-radius:50%;background:color-mix(in srgb, var(--ss-primary) 12%, transparent);color:var(--ss-primary);">
                    <x-ui-icon name="route" size="26" />
                </div>
                <h5 class="mb-1">Select a route</h5>
                <p class="text-muted small mb-4">Scheduling tasks are shown route by route. Choose the route you want to work on.</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    @foreach ($routes as $route)
                        <a href="{{ request()->fullUrlWithQuery(['route_id' => $route->id, 'page' => null]) }}" class="btn btn-sm btn-outline-primary">{{ $route->route_no }}</a>
                    @endforeach
                    <a href="{{ request()->fullUrlWithQuery(['route_id' => 'all', 'page' => null]) }}" class="btn btn-sm btn-light border">All routes</a>
                </div>
            </div>
        </div>
    @endif

    @if($view === 'calendar' && ! $needsRoute)
        {{-- ===== CALENDAR VIEW ===== --}}
        @php
            // Rev 9: one colour per ROUTE (R01 green, R02 pink, …) so routes are easy to tell apart
            $routePalette = [
                ['#D9F0DF', '#1E7A45'], ['#F9DDEB', '#A8306B'], ['#DCE9FB', '#2457A8'], ['#FCE7D2', '#A75A0C'],
                ['#E6DEFA', '#5B3FB0'], ['#D5F1F1', '#16767A'], ['#F8F0C9', '#83700F'], ['#F8DADA', '#A83232'],
                ['#DEE3F7', '#3B4A9C'], ['#E6F4D2', '#4E7A12'], ['#EEE2D6', '#7A5230'], ['#D6EEF8', '#17698C'],
            ];
            $routeOrder = $routes->sortBy('route_no', SORT_NATURAL)->pluck('id')->values();
            $routeColor = function ($routeId) use ($routePalette, $routeOrder) {
                $i = $routeOrder->search($routeId);
                return $i === false ? ['#ECEFF3', '#56606f'] : $routePalette[$i % count($routePalette)];
            };
            $monthRouteIds = collect($calendarWeeks)->flatten(1)->pluck('jobs')->flatten()->pluck('contract.route_id')->filter()->unique();
        @endphp
        @if ($monthRouteIds->isNotEmpty())
            <div class="sc-route-legend mb-2">
                @foreach ($routes->whereIn('id', $monthRouteIds)->sortBy('route_no', SORT_NATURAL) as $legendRoute)
                    @php [$lbg, $lfg] = $routeColor($legendRoute->id); @endphp
                    <span class="sc-route-key" style="background: {{ $lbg }}; color: {{ $lfg }};"><i style="background: {{ $lfg }};"></i>{{ $legendRoute->route_no }}</span>
                @endforeach
            </div>
            <style>
                .sc-route-legend { display: flex; flex-wrap: wrap; gap: 6px; }
                .sc-route-key { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 20px; }
                .sc-route-key i { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
            </style>
        @endif
        <div class="card sc-cal-card">
            <div class="sc-cal-grid">
                @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $dayName)
                    <div class="sc-cal-head">{{ $dayName }}</div>
                @endforeach
            </div>

            @foreach($calendarWeeks as $week)
                <div class="sc-cal-grid">
                    @foreach($week as $day)
                        <div class="sc-cal-day {{ $day['inMonth'] ? '' : 'out-month' }}">
                            <span class="sc-cal-daynum {{ $day['isToday'] ? 'today' : '' }}">{{ $day['date']->day }}</span>

                            @foreach($day['jobs']->take(3) as $i => $job)
                                @php [$pillBg, $pillFg] = $routeColor(optional($job->contract)->route_id); @endphp
                                <a href="{{ route('admin.scheduling.show', $job->contract_id) }}?unit_id={{ $job->elevator_unit_id }}"
                                    class="sc-cal-pill {{ $job->warnings ? 'has-warn' : '' }}" style="background:{{ $pillBg }}; color:{{ $pillFg }};"
                                    title="{{ optional($job->unit)->identification_no }}{{ optional($job->unit)->unit_number ? ' (' . $job->unit->unit_number . ')' : '' }} — {{ optional($job->contract)->project_name }} — {{ optional(optional($job->contract)->route)->route_no }} — {{ $job->technicianLabel() }}{{ $job->warnings ? ' — ⚠ ' . implode(', ', $job->warnings) : '' }}">
                                    @if ($job->warnings)<span class="sc-warn-dot">!</span>@endif{{ optional($job->unit)->identification_no }}
                                </a>
                            @endforeach

                            @if($day['jobs']->count() > 3)
                                <span class="sc-cal-more">+{{ $day['jobs']->count() - 3 }} more</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        <script>
            document.querySelectorAll('.filter-auto').forEach(select => {
                select.addEventListener('change', function() {
                    document.getElementById('calMonthForm').submit();
                });
            });
        </script>

    @elseif(! $needsRoute)
        {{-- ===== LIST VIEW — filters live in the column headings ===== --}}
        @php
            $routeOptions = ['all' => 'All routes'] + $routes->pluck('route_no', 'id')->all();
            $engineerOptions = $engineers->pluck('name', 'id')->all();
            $supervisorOptions = $supervisors->pluck('name', 'id')->all();
            $technicianOptions = $technicians->pluck('name', 'id')->all();
            $scheduledOptions = ['yes' => 'Fully Scheduled', 'partial' => 'Partially Scheduled', 'no' => 'Not Scheduled', 'pending' => 'Needs scheduling'];
        @endphp
        <form method="GET" action="{{ route('admin.scheduling.index') }}" id="filterForm">
            <input type="hidden" name="view" value="list">
            @foreach (['sort', 'dir'] as $keep)
                @if (request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif
            @endforeach
        </form>

        <x-active-filters :keep="['view', 'route_id']" :filters="[
            'search' => 'Search',
            'project' => 'Project',
            'engineer_id' => ['Engineer', $engineerOptions],
            'supervisor_id' => ['Supervisor', $supervisorOptions],
            'technician_id' => ['Technician', $technicianOptions],
            'scheduled' => ['Status', $scheduledOptions],
        ]" />

        <div class="card sc-card">
            <div class="table-responsive">
                <table class="sc-list-table">
                    <thead>
                        <tr>
                            <th>S/N</th>
                            <th><x-th-filter label="Project" name="project" sort="project_name" /></th>
                            <th><x-th-filter label="Engineer" name="engineer_id" type="select" :options="$engineerOptions" /></th>
                            <th><x-th-filter label="Route" name="route_id" type="select" :options="$routeOptions" /></th>
                            <th><x-th-filter label="Supervisor" name="supervisor_id" type="select" :options="$supervisorOptions" /></th>
                            <th><x-th-filter label="Technician" name="technician_id" type="select" :options="$technicianOptions" /></th>
                            <th>Units</th>
                            <th><x-th-filter label="Contract Status" name="scheduled" type="select" :options="$scheduledOptions" /></th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($contracts as $contract)
                            @php
                                $statusLabelMap = [
                                    'not_scheduled' => ['Not Scheduled', 'pending'],
                                    'partial'       => ['Partially Scheduled', 'pending'],
                                    'complete'      => ['Scheduled', 'scheduled'],
                                    'no_units'      => ['No Units', 'none'],
                                ];
                                [$contractStatusLabel, $contractStatusClass] = $statusLabelMap[$contract->scheduling_status] ?? ['Unknown', 'none'];
                            @endphp
                            <tr>
                                <td>{{ $contracts->firstItem() + $loop->index }}</td>
                                <td>
                                    <a href="{{ route('admin.contracts.show', $contract->id) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ $contract->project_name }}
                                    </a>
                                    <div class="text-muted" style="font-size:12px;">
                                        {{ $contract->location }}
                                        @if ($contract->renewals->count())
                                            <span class="sc-badge-renewed">Renewed {{ $contract->renewals->count() }}x</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ optional($contract->engineer)->name ?? '—' }}</td>
                                <td>
                                    @if ($contract->route)
                                        <span class="badge badge-soft-secondary">{{ $contract->route->route_no }}</span>
                                    @else
                                        <span class="text-muted">Not set</span>
                                    @endif
                                </td>
                                <td>{{ optional($contract->supervisor)->name ?? '—' }}</td>
                                <td>{{ $contract->technician_names ?: (optional($contract->technician)->name ?? '—') }}</td>
                                <td>{{ $contract->scheduled_units_count ?? 0 }} / {{ $contract->total_units_count ?? 0 }}</td>
                                <td>
                                    <span class="sc-pill ui-tint" style="--c: {{ ['scheduled' => '#2E9E5B', 'pending' => '#E08A00'][$contractStatusClass] ?? '#8792a2' }};">{{ $contractStatusLabel }}</span>
                                </td>
                                @php
                                    $canView = in_array($contract->scheduling_status, ['complete', 'partial']);
                                    $canSchedule = in_array($contract->scheduling_status, ['partial', 'not_scheduled']);
                                @endphp
                                <td class="text-center">
                                    <div class="sc-act-group">
                                        @if ($canView)
                                            <a href="{{ route('admin.scheduling.show', $contract->id) }}" class="sc-act-btn view"
                                                title="Open the PPM schedule">
                                                <iconify-icon icon="solar:eye-outline"></iconify-icon> View
                                            </a>
                                        @endif

                                        @if ($canSchedule)
                                            <a href="{{ route('admin.scheduling.create', $contract->id) }}" class="sc-act-btn schedule"
                                                title="{{ $contract->scheduling_status === 'partial' ? 'Schedule the remaining units' : 'Schedule PPM for this project' }}">
                                                <iconify-icon icon="solar:calendar-add-outline"></iconify-icon> Schedule
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-5">
                                    <iconify-icon icon="solar:calendar-mark-outline" style="font-size: 32px; opacity: 0.4;"></iconify-icon>
                                    <p class="mb-0 mt-2">No active projects found.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-2">
            {{ $contracts->links() }}
        </div>

        <script>
            document.querySelectorAll('.filter-auto').forEach(select => {
                select.addEventListener('change', function() {
                    document.getElementById('filterForm').submit();
                });
            });

</script>
    @endif
@endsection
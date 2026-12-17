@extends('layouts.vertical', ['subtitle' => 'Projects'])

@section('content')
    @include('layouts.partials.page-title', ['title' => 'Contracts', 'subtitle' => 'Projects', 'export' => true])

    @php
        $typeColorMap = [
            'Residential' => '#2E5AAC',
            'Commercial' => '#17A2B8',
            'Industrial' => '#6b7280',
            'Hospital' => '#D64545',
            'Hotel' => '#9B59B6',
            'Mixed Use' => '#F0A202',
        ];
        if (! function_exists('typeColor')) {
            function typeColor($type, $map)
            {
                return $map[$type] ?? '#56606f';
            }
        }
        if (! function_exists('sortLink')) {
            function sortLink($column, $label, $sort, $dir)
            {
                $newDir = $sort === $column && $dir === 'asc' ? 'desc' : 'asc';
                $icon = $sort === $column ? ($dir === 'asc' ? '↑' : '↓') : '<span style="opacity:.35">↕</span>';
                $url = e(request()->fullUrlWithQuery(['sort' => $column, 'dir' => $newDir]));
                return "<a href=\"{$url}\">{$label} {$icon}</a>";
            }
        }
    @endphp

    <style>
        @media (max-width: 575.98px) {
            html .ct-stat-card .card-body > div > .small.text-muted { white-space: normal !important; overflow: visible !important; line-height: 1.25; }
        }

        .ct-stat-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(15, 42, 67, 0.06);
        }

        .ct-stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .ct-project-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 42, 67, 0.06);
            transition: box-shadow .15s ease, transform .15s ease;
        }

        .ct-project-card:hover {
            box-shadow: 0 6px 16px rgba(15, 42, 67, 0.10);
            transform: translateY(-2px);
        }

        .ct-project-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--ui-text);
            margin: 0;
        }

        .ct-meta-row {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: var(--ui-text-2);
        }

        .ct-progress-track {
            height: 5px;
            border-radius: 4px;
            background: var(--ui-raised);
            overflow: hidden;
        }

        .ct-progress-fill {
            height: 100%;
            border-radius: 4px;
        }

        .ct-info-pill {
            background: var(--ui-raised);
            border-radius: 8px;
            padding: 6px 10px;
            text-align: center;
            flex: 1;
        }

        .ct-info-pill .val {
            font-size: 15px;
            font-weight: 600;
            color: var(--ui-text);
            line-height: 1.2;
        }

        .ct-info-pill .lbl {
            font-size: 11px;
            color: var(--ui-muted);
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .ct-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--ui-border);
            color: var(--ui-text-2);
            transition: all .15s ease;
        }

        .ct-icon-btn:hover {
            background: var(--ui-raised);
        }

        .ct-icon-btn.danger:hover {
            background: #fdeeee;
            color: #d64545;
            border-color: #f6d7d7;
        }

        .ct-icon-btn.primary:hover {
            background: var(--ui-accent-soft);
            color: var(--ui-accent);
            border-color: var(--ui-border-strong);
        }

        .ct-view-toggle {
            border: 1px solid var(--ui-border);
            border-radius: 8px;
            overflow: hidden;
        }

        .ct-view-toggle a {
            padding: 6px 14px;
            font-size: 13px;
            color: var(--ui-text-2);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .ct-view-toggle a.active {
            background: var(--ui-accent);
            color: #fff;
        }

        .ct-list-table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            font-size: 13px;
        }

        .ct-list-table thead th {
            background: var(--ui-raised);
            color: var(--ui-text-2);
            font-weight: 600;
            padding: 10px 12px;
            border-bottom: 1px solid var(--ui-border);
            white-space: nowrap;
        }

        .ct-list-table thead th a {
            color: inherit;
            text-decoration: none;
        }

        .ct-list-table thead th a:hover {
            color: var(--ui-accent);
        }

        .ct-list-table tbody td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--ui-border);
            vertical-align: middle;
            white-space: nowrap; /* full text on one line — the table scrolls sideways instead of squeezing */
        }

        .ct-list-table tbody tr:hover {
            background: var(--ui-raised);
        }

        .ct-status-pill {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            color: #fff;
            min-width: 90px;
            text-align: center;
        }

        .ct-filter-select {
            font-size: 12px;
            padding: 3px 6px;
            border-radius: 6px;
            border: 1px solid var(--ui-border);
            background: var(--ui-surface);
            max-width: 140px;
        }

        /* =========================
           TOOLBAR ACTIONS (right side: Bulk Upload + New Project)
        ========================= */
        .ct-toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .ct-toolbar-actions .btn {
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 0 16px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
            white-space: nowrap;
            line-height: 1;
        }

        .ct-toolbar-actions .btn iconify-icon {
            font-size: 16px;
        }

        .ct-toolbar-actions .btn-outline-primary {
            border: 1px solid var(--ui-border-strong);
            color: var(--ui-accent);
            background: var(--ui-surface);
        }

        .ct-toolbar-actions .btn-outline-primary:hover {
            background: var(--ui-accent-soft);
            border-color: var(--ui-accent);
            color: var(--ui-accent);
        }

        .ct-toolbar-actions .btn-primary {
            background: var(--ui-accent);
            border: 1px solid var(--ui-accent);
        }

        .ct-toolbar-actions .btn-primary:hover {
            background: #1F4590;
            border-color: #1F4590;
        }

        .ct-bulk-bar {
            display: none;
            align-items: center;
            gap: 10px;
            background: #EAF0FB;
            border: 1px solid var(--ui-border-strong);
            border-radius: 10px;
            padding: 8px 14px;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .ct-bulk-bar.show {
            display: flex;
        }

        @media (max-width: 767.98px) {
            .ct-toolbar-actions {
                width: 100%;
                justify-content: stretch;
            }

            .ct-toolbar-actions .btn {
                flex: 1;
            }
        }
    </style>

    {{-- Quick status strip (Grid view only) --}}
    @if ($view === 'grid')
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="card ct-stat-card">
                    <div class="card-body d-flex align-items-center gap-2">
                        <div class="ct-stat-icon" style="background: var(--ui-accent-soft); color: var(--ui-accent);">
                            <iconify-icon icon="solar:buildings-outline"></iconify-icon>
                        </div>
                        <div>
                            <div class="fw-bold" style="font-size:20px; color:#16233b;">{{ number_format($projectCount) }}</div>
                            <div class="small text-muted">Total Projects</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card ct-stat-card">
                    <div class="card-body d-flex align-items-center gap-2">
                        <div class="ct-stat-icon" style="background: rgba(46,158,91,0.10); color: #2E9E5B;">
                            <iconify-icon icon="solar:check-circle-outline"></iconify-icon>
                        </div>
                        <div>
                            <div class="fw-bold" style="font-size:20px; color:#16233b;">
                                {{ $statusCounts['active'] ?? 0 }}</div>
                            <div class="small text-muted">Active Locations</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card ct-stat-card">
                    <div class="card-body d-flex align-items-center gap-2">
                        <div class="ct-stat-icon" style="background: rgba(240,162,2,0.10); color: #F0A202;">
                            <iconify-icon icon="solar:clock-circle-outline"></iconify-icon>
                        </div>
                        <div>
                            <div class="fw-bold" style="font-size:20px; color:#16233b;">
                                {{ $statusCounts['expired'] ?? 0 }}</div>
                            <div class="small text-muted">Expired Locations</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card ct-stat-card">
                    <div class="card-body d-flex align-items-center gap-2">
                        <div class="ct-stat-icon" style="background: rgba(214,69,69,0.10); color: #D64545;">
                            <iconify-icon icon="solar:close-circle-outline"></iconify-icon>
                        </div>
                        <div>
                            <div class="fw-bold" style="font-size:20px; color:#16233b;">
                                {{ $statusCounts['cancelled'] ?? 0 }}</div>
                            <div class="small text-muted">Cancelled Locations</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Toolbar: view toggle + search + filters --}}
    <form method="GET" action="{{ route('admin.contracts.index') }}" id="filterForm" class="row g-2 mb-2 align-items-end">
        <div class="col-auto">
            <div class="ct-view-toggle d-flex">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}"
                    class="{{ $view === 'grid' ? 'active' : '' }}">
                    <iconify-icon icon="solar:widget-outline"></iconify-icon> Grid
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}"
                    class="{{ $view === 'list' ? 'active' : '' }}">
                    <iconify-icon icon="solar:list-outline"></iconify-icon> List
                </a>
            </div>
        </div>
        <input type="hidden" name="view" value="{{ $view }}">
        @foreach (['sort', 'dir'] as $keep)
            @if (request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif
        @endforeach
        @if ($view === 'grid')
            <div class="col-auto">
                <input type="text" name="search" id="searchInput" class="form-control" style="width: 220px;"
                    placeholder="Search by project, location, unit ID..." value="{{ request('search') }}" form="filterForm">
            </div>
            <div class="col-auto">
                <select name="status" class="form-select filter-auto" style="width: 150px;" form="filterForm">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="expired" {{ request('status') == 'expired' ? 'selected' : '' }}>Expired</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
        @endif
        @if ($view === 'grid' && request()->hasAny(['search', 'status']))
            <div class="col-auto">
                <a href="{{ route('admin.contracts.index') }}?view={{ $view }}" class="btn btn-outline-secondary"
                    title="Clear filters">
                    <iconify-icon icon="solar:close-circle-outline"></iconify-icon>
                </a>
            </div>
        @endif
    </form>

    @php $canEditMaster = \App\Models\Contract::canEdit(auth()->user()); @endphp
    {{-- Action buttons: own row, right-aligned, evenly spaced (Rev 9: editors only) --}}
    @if ($canEditMaster)
    <div class="d-flex justify-content-end mb-3">
        <div class="ct-toolbar-actions">
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                data-bs-target="#manageRoutesModal">
                <iconify-icon icon="solar:routing-2-outline"></iconify-icon> Manage Routes
            </button>
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                data-bs-target="#masterListUploadModal">
                <iconify-icon icon="solar:upload-outline"></iconify-icon> Bulk Upload
            </button>
            <a href="{{ route('admin.contracts.create') }}" class="btn btn-primary">
                <iconify-icon icon="solar:add-circle-outline"></iconify-icon> New Project
            </a>
        </div>
    </div>
    @else
        <div class="alert alert-light border small d-flex align-items-center gap-2 mb-3">
            <x-ui-icon name="eye" size="16" /> View only — projects and units are added and edited by the Super Admin, Admin or Manager.
        </div>
    @endif

    @if ($view === 'list')
        {{-- ===== LIST VIEW: one row per unit, full contract + unit detail ===== --}}
        <x-active-filters :keep="['view']" :filters="[
            'search' => 'Search',
            'f_unit' => 'Unit ID', 'f_unit_no' => 'Unit No', 'f_project' => 'Project',
            'project_type' => 'Type', 'f_location' => 'Location', 'f_contract' => 'Contract No',
            'route_id' => ['Route', $routes->pluck('route_no', 'id')->all()],
            'engineer_id' => ['Engineer', $engineers->pluck('name', 'id')->all()],
            'f_supervisor' => 'Supervisor', 'f_technician' => 'Technician',
            'start_from' => 'Start from', 'start_to' => 'Start to', 'end_from' => 'End from', 'end_to' => 'End to',
            'status' => 'Status', 'unit_type' => 'Unit Type', 'elevator_type' => 'Elevator Type',
            'f_speed' => 'Speed', 'f_capacity' => 'Capacity', 'f_brand' => 'Brand', 'f_model' => 'Model',
            'created_from' => 'Created from', 'created_to' => 'Created to',
        ]" />
        @if ($canEditMaster)
        <div class="ct-bulk-bar" id="bulkBar">
            <strong><span id="bulkCount">0</span> row(s) selected</strong>
            <button type="button" class="btn btn-sm btn-outline-danger" id="bulkDeleteUnits">
                <iconify-icon icon="solar:trash-bin-minimalistic-outline"></iconify-icon> Delete selected units
            </button>
            <button type="button" class="btn btn-sm btn-danger" id="bulkDeleteProjects">
                <iconify-icon icon="solar:buildings-outline"></iconify-icon> Delete whole projects
            </button>
            <button type="button" class="btn btn-sm btn-link text-muted" id="bulkClear">Clear selection</button>
        </div>
        @endif

        <div class="card ct-stat-card">
            <div class="table-responsive">
                <table class="ct-list-table">
                    <thead>
                        <tr>
                            <th style="width:34px;"><input type="checkbox" class="form-check-input" id="selectAllRows"
                                    title="Select all rows on this page"></th>
                            <th>No</th>
                            <th><x-th-filter label="Unit ID" name="f_unit" sort="identification_no" /></th>
                            <th><x-th-filter label="Unit No" name="f_unit_no" sort="unit_number" /></th>
                            <th><x-th-filter label="Project" name="f_project" sort="project_name" /></th>
                            <th><x-th-filter label="Type" name="project_type" type="select" :options="array_combine($projectTypes, $projectTypes)" sort="project_type" /></th>
                            <th><x-th-filter label="Location" name="f_location" sort="location" /></th>
                            <th><x-th-filter label="Contract No" name="f_contract" sort="contract_number" /></th>
                            <th><x-th-filter label="Route" name="route_id" type="select" :options="$routes->pluck('route_no', 'id')->all()" sort="route_no" /></th>
                            <th><x-th-filter label="Engineer" name="engineer_id" type="select" :options="$engineers->pluck('name', 'id')->all()" sort="engineer_name" /></th>
                            <th><x-th-filter label="Supervisor" name="f_supervisor" sort="supervisor_name" /></th>
                            <th><x-th-filter label="Technician" name="f_technician" sort="technician_name" /></th>
                            <th><x-th-filter label="Start" type="daterange" from="start_from" to="start_to" sort="contract_start_date" /></th>
                            <th><x-th-filter label="End" type="daterange" from="end_from" to="end_to" sort="contract_end_date" /></th>
                            <th><x-th-filter label="Contract Status" name="status" type="select" :options="['active' => 'Active', 'expired' => 'Expired', 'cancelled' => 'Cancelled']" sort="contract_status" /></th>
                            <th><x-th-filter label="Unit Type" name="unit_type" type="select" :options="array_combine($unitTypes, $unitTypes)" sort="unit_type" /></th>
                            <th><x-th-filter label="Elevator Type" name="elevator_type" type="select" :options="array_combine($elevatorTypes, $elevatorTypes)" sort="elevator_type" /></th>
                            <th><x-th-filter label="Speed" name="f_speed" sort="speed" /></th>
                            <th><x-th-filter label="Capacity" name="f_capacity" sort="capacity" /></th>
                            <th><x-th-filter label="Brand" name="f_brand" sort="brand" /></th>
                            <th><x-th-filter label="Model" name="f_model" sort="model" /></th>
                            <th><x-th-filter label="Log Created" type="daterange" from="created_from" to="created_to" sort="created_at" /></th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($units as $unit)
                            @php
                                $statusColor = match ($unit->contract_status) {
                                    'active' => '#2E9E5B',
                                    'expired' => '#F0A202',
                                    'cancelled' => '#D64545',
                                    default => '#8792a2',
                                };
                            @endphp
                            <tr>
                                <td>@if ($canEditMaster)<input type="checkbox" class="form-check-input row-select" value="{{ $unit->id }}">@endif</td>
                                <td>{{ $units->firstItem() + $loop->index }}</td>
                                <td class="fw-semibold">{{ $unit->identification_no }}</td>
                                <td>{{ $unit->unit_number ?? '—' }}</td>
                                <td>
                                    <a href="{{ route('admin.contracts.show', $unit->contract_id) }}"
                                        class="fw-semibold text-dark">
                                        {{ $unit->project_name }}
                                    </a>
                                </td>
                                <td>
                                    @if ($unit->project_type)
                                        @php $tColor = typeColor($unit->project_type, $typeColorMap); @endphp
                                        <span class="ct-status-pill ui-tint"
                                            style="--c: {{ $tColor }};">{{ $unit->project_type }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $unit->location }}</td>
                                <td>{{ $unit->contract_number }}</td>
                                <td>{{ $unit->route_no ?? '—' }}</td>
                                <td>{{ $unit->engineer_name ?? '—' }}</td>
                                <td>{{ $unit->supervisor_name ?? '—' }}</td>
                                <td>{{ $unit->technician_name ?? '—' }}</td>
                                <td>{{ \Carbon\Carbon::parse($unit->contract_start_date)->format('d M Y') }}</td>
                                <td>{{ \Carbon\Carbon::parse($unit->contract_end_date)->format('d M Y') }}</td>
                                <td><span class="ct-status-pill ui-tint"
                                        style="--c: {{ $statusColor }};">{{ ucfirst($unit->contract_status) }}</span>
                                </td>
                                <td>{{ $unit->unit_type }}</td>
                                <td>{{ $unit->elevator_type ?? '—' }}</td>
                                <td>{{ $unit->speed ?? '—' }}</td>
                                <td>{{ $unit->capacity ?? '—' }}</td>
                                <td>{{ $unit->brand ?? '—' }}</td>
                                <td>{{ $unit->model ?? '—' }}</td>
                                <td class="text-nowrap" title="{{ $unit->created_at?->format('d M Y h:i A') }}">
                                    {{ $unit->created_at?->format('d M Y') ?? '—' }}
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-2">
                                        <a href="{{ route('admin.contracts.show', $unit->contract_id) }}"
                                            class="ct-icon-btn" title="View Contract">
                                            <iconify-icon icon="solar:eye-outline"
                                                style="font-size: 15px;"></iconify-icon>
                                        </a>
                                        @if ($canEditMaster)
                                        <a href="{{ route('admin.contracts.edit', $unit->contract_id) }}"
                                            class="ct-icon-btn primary" title="Edit Contract">
                                            <iconify-icon icon="solar:pen-2-outline"
                                                style="font-size: 15px;"></iconify-icon>
                                        </a>
                                        <button type="button"
                                            class="ct-icon-btn danger border-0 bg-transparent delete-contract"
                                            data-id="{{ $unit->contract_id }}" title="Delete Project">
                                            <iconify-icon icon="solar:trash-bin-minimalistic-outline"
                                                style="font-size: 15px;"></iconify-icon>
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="23" class="text-center text-muted py-5">
                                    <iconify-icon icon="solar:widget-5-outline"
                                        style="font-size: 32px; opacity: 0.4;"></iconify-icon>
                                    <p class="mb-0 mt-2">No units match these filters.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="d-flex justify-content-end mt-2">
            {{ $units->links() }}
        </div>
    @else
        {{-- ===== GRID VIEW ===== --}}
        <div class="row">
            @forelse($contracts as $contract)
                @php
                    $statusMap = [
                        'active' => ['color' => '#2E9E5B', 'bg' => 'rgba(46,158,91,0.10)', 'label' => 'Active'],
                        'expired' => ['color' => '#F0A202', 'bg' => 'rgba(240,162,2,0.10)', 'label' => 'Expired'],
                        'cancelled' => ['color' => '#D64545', 'bg' => 'rgba(214,69,69,0.10)', 'label' => 'Cancelled'],
                    ];
                    $s = $statusMap[$contract->status] ?? [
                        'color' => '#8792a2',
                        'bg' => 'rgba(135,146,162,0.10)',
                        'label' => ucfirst($contract->status),
                    ];
                    $progress = $contract->progressPercent();
                    $daysLeft = $contract->daysRemaining();
                @endphp
                <div class="col-md-4 mb-4">
                    <div class="card ct-project-card h-100" style="--ct-accent: {{ $s['color'] }};">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <p class="ct-project-title">{{ $contract->project_name }}</p>
                                <span class="badge"
                                    style="background: {{ $s['bg'] }}; color: {{ $s['color'] }}; font-weight: 600;">
                                    {{ $s['label'] }}
                                </span>
                            </div>

                            <div class="ct-meta-row mb-1">
                                <iconify-icon icon="solar:map-point-outline"></iconify-icon> {{ $contract->location }}
                            </div>
                            <div class="ct-meta-row mb-3">
                                <iconify-icon icon="solar:hashtag-outline"></iconify-icon>
                                {{ $contract->contract_number }}
                            </div>

                            <div class="d-flex justify-content-between mb-1" style="font-size: 12px; color:#8792a2;">
                                <span>{{ $contract->contract_start_date->format('d M Y') }}</span>
                                <span>{{ $contract->contract_end_date->format('d M Y') }}</span>
                            </div>
                            <div class="ct-progress-track mb-1">
                                <div class="ct-progress-fill"
                                    style="width: {{ $progress }}%; background-color: {{ $s['color'] }};"></div>
                            </div>
                            <p class="small mb-3" style="color: {{ $s['color'] }};">
                                @if ($contract->status === 'active' && $daysLeft > 0)
                                    <iconify-icon icon="solar:hourglass-outline" style="font-size:13px;"></iconify-icon>
                                    {{ $daysLeft }} days remaining
                                @elseif($contract->status === 'active')
                                    Ending very soon
                                @else
                                    {{ $s['label'] }}
                                @endif
                            </p>

                            <div class="d-flex gap-2 mb-3">
                                <div class="ct-info-pill">
                                    <div class="val">{{ $contract->elevatorUnits->count() }}</div>
                                    <div class="lbl">Units</div>
                                </div>
                                <div class="ct-info-pill">
                                    <div class="val" style="font-size:13px;">
                                        {{ optional($contract->engineer)->name ?? '—' }}</div>
                                    <div class="lbl">Engineer</div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <a href="{{ route('admin.contracts.show', $contract->id) }}" class="btn btn-sm"
                                    style="background: {{ $s['bg'] }}; color: {{ $s['color'] }}; font-weight: 600; border: none;">
                                    View Details
                                </a>
                                @if ($canEditMaster)
                                <div class="d-flex gap-2">
                                    <a href="{{ route('admin.contracts.edit', $contract->id) }}"
                                        class="ct-icon-btn primary" title="Edit">
                                        <iconify-icon icon="solar:pen-2-outline" style="font-size: 16px;"></iconify-icon>
                                    </a>
                                    <button type="button"
                                        class="ct-icon-btn danger border-0 bg-transparent delete-contract"
                                        data-id="{{ $contract->id }}" title="Delete">
                                        <iconify-icon icon="solar:trash-bin-minimalistic-outline"
                                            style="font-size: 16px;"></iconify-icon>
                                    </button>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card ct-stat-card">
                        <div class="card-body text-center text-muted py-5">
                            <iconify-icon icon="solar:buildings-outline"
                                style="font-size: 40px; opacity: 0.4;"></iconify-icon>
                            <p class="mb-2 mt-2">No projects yet.</p>
                            @if ($canEditMaster)
                            <a href="{{ route('admin.contracts.create') }}" class="btn btn-primary btn-sm">Create your
                                first project</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="d-flex justify-content-end">
            {{ $contracts->links() }}
        </div>
    @endif

    <div class="modal fade" id="manageRoutesModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Manage Routes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        Remove a route that was added by mistake. A route used by a project with units cannot be
                        deleted — move those projects to another route first. Routes held only by <strong>empty</strong>
                        projects (no units, no jobs — e.g. left over from a wrong bulk upload) can be deleted; the empty
                        projects are removed with them. Hover the Projects count to see which projects use a route.
                    </p>
                    <div id="routesMessage"></div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Route</th>
                                    <th>Description</th>
                                    <th>Team</th>
                                    <th class="text-center">Projects</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody id="routesTableBody">
                                <tr><td colspan="5" class="text-center text-muted py-3">Loading…</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="masterListUploadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bulk Upload — New Projects</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="masterListUploadMessage"></div>

                    <p class="text-muted small">
                        This adds <strong>new</strong> projects and units only — it will not change any existing project.
                        Download the template, fill it in (repeat the project columns on every unit row that belongs to the
                        same project), then upload it below.
                    </p>

                    <a href="{{ route('admin.contracts.master-list.template') }}"
                        class="btn btn-sm btn-outline-secondary mb-3">
                        <iconify-icon icon="solar:download-outline" style="margin-right:4px;"></iconify-icon> Download
                        Template
                    </a>

                    <form id="masterListUploadForm" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Excel File</label>
                            <input type="file" name="master_list_file" class="form-control" accept=".xlsx,.xls,.csv"
                                required>
                        </div>
                    </form>

                    <div id="masterListRowErrors" class="small text-danger" style="max-height:180px; overflow-y:auto;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="masterListUploadBtn" class="btn btn-primary">Upload</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('masterListUploadBtn').addEventListener('click', function() {
            const form = document.getElementById('masterListUploadForm');
            const formData = new FormData(form);
            const msgBox = document.getElementById('masterListUploadMessage');
            const rowErrorsBox = document.getElementById('masterListRowErrors');
            const btn = this;

            const fileInput = form.querySelector('input[type="file"]');
            if (!fileInput.files.length) {
                ssMarkField(fileInput, 'Choose the Excel file to upload.');
                return;
            }
            ssClearField(fileInput);

            btn.disabled = true;
            btn.innerText = 'Uploading...';
            msgBox.innerHTML = '';
            rowErrorsBox.innerHTML = '';

            fetch("{{ route('admin.contracts.master-list.import') }}", {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                    }
                })
                .then(response => response.json())
                .then(data => {
                    btn.disabled = false;
                    btn.innerText = 'Upload';

                    if (data.success) {
                        if (data.row_errors && data.row_errors.length) {
                            // uploaded, but some rows were skipped: list them before reloading
                            ssDialog.open({ type: 'warning', title: 'Uploaded — some rows were skipped', message: data.message,
                                list: data.row_errors, confirmText: 'OK' }).then(() => window.location.reload());
                        } else {
                            ssDialog.done(data.message, 'reload');
                        }
                    } else {
                        // a problem with the file itself goes under the file field; anything else in a pop-up
                        if (data.errors?.master_list_file) ssMarkField(fileInput, data.errors.master_list_file[0]);
                        else ssDialog.errors(Object.values(data.errors || {}).flat().concat(data.errors ? [] : [data.message || 'Upload failed.']), 'Upload failed');
                    }
                })
                .catch(error => {
                    btn.disabled = false;
                    btn.innerText = 'Upload';
                    ssDialog.alert({ type: 'error', title: 'Connection problem', message: 'Could not reach the server. Please check your connection and try again.' });
                });
        });
    </script>

    <script>
        document.querySelectorAll('.filter-auto').forEach(select => {
            select.addEventListener('change', function() {
                document.getElementById('filterForm').submit();
            });
        });

        let searchTimeout;
        document.getElementById('searchInput')?.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                document.getElementById('filterForm').submit();
            }, 600);
        });

        // Delete one project. A project with recorded work is blocked — except for a Super Admin,
        // who can force it after typing the project name exactly.
        function deleteProject(contractId, extra) {
            fetch("{{ url('admin/contracts') }}/" + contractId, {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' },
                    body: JSON.stringify(extra)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        ssDialog.done(data.message, 'reload');
                        return;
                    }
                    if (!data.can_force) {
                        Swal.fire('Cannot delete', data.message, 'error');
                        return;
                    }
                    Swal.fire({
                        title: 'Delete project with work history?',
                        html: `<p class="small mb-2">${data.message.replace(/</g, '&lt;')}</p>
                               <p class="small mb-1">Type the project name to confirm: <strong>${data.project.replace(/</g, '&lt;')}</strong></p>`,
                        input: 'text',
                        inputPlaceholder: 'Project name',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Delete permanently',
                        inputValidator: value => value.trim() !== data.project.trim() ? 'The name does not match.' : undefined
                    }).then(r => {
                        if (r.isConfirmed) deleteProject(contractId, { force: true, confirm_name: r.value });
                    });
                });
        }

        document.querySelectorAll('.delete-contract').forEach(button => {
            button.addEventListener('click', function() {
                let contractId = this.dataset.id;
                Swal.fire({
                    title: 'Are you sure?',
                    text: "This will permanently delete the project and all its units.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) deleteProject(contractId, {});
                });
            });
        });

        // ===== Master list: select rows + bulk delete =====
        const rowSelects = Array.from(document.querySelectorAll('.row-select'));
        const selectAllRows = document.getElementById('selectAllRows');
        const bulkBar = document.getElementById('bulkBar');

        function selectedUnitIds() {
            return rowSelects.filter(c => c.checked).map(c => parseInt(c.value));
        }

        function refreshBulkBar() {
            if (!bulkBar) return;
            const count = selectedUnitIds().length;
            document.getElementById('bulkCount').textContent = count;
            bulkBar.classList.toggle('show', count > 0);
            if (selectAllRows) {
                selectAllRows.checked = rowSelects.length > 0 && count === rowSelects.length;
                selectAllRows.indeterminate = count > 0 && count < rowSelects.length;
            }
        }

        selectAllRows?.addEventListener('change', function() {
            rowSelects.forEach(c => c.checked = this.checked);
            refreshBulkBar();
        });
        rowSelects.forEach(c => c.addEventListener('change', refreshBulkBar));
        document.getElementById('bulkClear')?.addEventListener('click', function() {
            rowSelects.forEach(c => c.checked = false);
            refreshBulkBar();
        });

        function bulkDelete(mode) {
            const ids = selectedUnitIds();
            if (!ids.length) return;

            const text = mode === 'projects'
                ? 'This permanently deletes every project the selected rows belong to, with ALL of their units and scheduled visits. Projects with recorded maintenance work are skipped.'
                : `This permanently deletes ${ids.length} selected unit(s) and their upcoming visits. Units with recorded maintenance work are skipped.`;

            Swal.fire({
                title: mode === 'projects' ? 'Delete whole projects?' : 'Delete selected units?',
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, delete'
            }).then((result) => {
                if (!result.isConfirmed) return;

                fetch("{{ route('admin.contracts.bulk-destroy') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': "{{ csrf_token() }}",
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ mode: mode, unit_ids: ids })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const skipped = (data.skipped || []).length
                                ? '<br><br><small>Skipped:<br>' + data.skipped.map(s => s.replace(/</g, '&lt;')).join('<br>') + '</small>'
                                : '';
                            if (skipped) ssDialog.open({ type: 'warning', title: 'Done — some were skipped', html: data.message + skipped, confirmText: 'OK' }).then(() => location.reload());
                            else ssDialog.done(data.message, 'reload');
                        } else {
                            ssDialog.errors(Object.values(data.errors || {}).flat().length ? Object.values(data.errors).flat() : 'Delete failed.', 'Could not delete');
                        }
                    });
            });
        }

        document.getElementById('bulkDeleteUnits')?.addEventListener('click', () => bulkDelete('units'));
        document.getElementById('bulkDeleteProjects')?.addEventListener('click', () => bulkDelete('projects'));

        // ===== Manage Routes =====
        const routesBody = document.getElementById('routesTableBody');
        const routesMessage = document.getElementById('routesMessage');
        let routesChanged = false;

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function loadRoutes() {
            fetch("{{ route('admin.routes.index') }}", { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(data => {
                    if (!data.routes.length) {
                        routesBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">No routes yet.</td></tr>';
                        return;
                    }
                    routesBody.innerHTML = data.routes.map(route => `
                        <tr>
                            <td class="fw-semibold">${escapeHtml(route.route_no)}</td>
                            <td class="ss-wrap">${escapeHtml(route.description) || '<span class="text-muted">—</span>'}</td>
                            <td class="small">${escapeHtml(route.people) || '<span class="text-muted">—</span>'}</td>
                            <td class="text-center" title="${escapeHtml(route.projects)}">
                                ${route.contracts_count}
                                ${route.empty_count > 0 ? `<div class="small text-warning fw-semibold">${route.empty_count} empty</div>` : ''}
                            </td>
                            <td class="text-end">
                                ${route.deletable
                                    ? `<button type="button" class="btn btn-sm btn-outline-danger delete-route" data-id="${route.id}" data-name="${escapeHtml(route.route_no)}" data-empty="${route.empty_count}">Delete</button>`
                                    : `<span class="small text-muted" title="Used by: ${escapeHtml(route.projects)}">In use</span>`}
                            </td>
                        </tr>`).join('');

                    routesBody.querySelectorAll('.delete-route').forEach(btn => {
                        btn.addEventListener('click', async function() {
                            const empty = parseInt(this.dataset.empty || '0');
                            const note = empty > 0 ? `Its ${empty} empty project(s) (no units, no jobs) will be deleted too.` : 'This cannot be undone.';
                            if (!await ssDialog.confirm({ title: `Delete route ${this.dataset.name}?`, message: note, confirmText: 'Delete route', danger: true })) return;
                            fetch("{{ url('admin/routes') }}/" + this.dataset.id, {
                                    method: 'DELETE',
                                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}", 'Accept': 'application/json' }
                                })
                                .then(r => r.json())
                                .then(res => {
                                    routesChanged = routesChanged || res.success;
                                    routesMessage.innerHTML = '';
                                    if (res.success) ssDialog.toast(res.message);
                                    else ssDialog.alert({ type: 'error', title: 'Could not delete', message: res.message });
                                    loadRoutes();
                                });
                        });
                    });
                });
        }

        document.getElementById('manageRoutesModal').addEventListener('show.bs.modal', function() {
            routesMessage.innerHTML = '';
            loadRoutes();
        });
        document.getElementById('manageRoutesModal').addEventListener('hidden.bs.modal', function() {
            if (routesChanged) location.reload(); // refresh the route filter list
        });
    </script>
@endsection
@extends('layouts.vertical', ['subtitle' => 'Timesheet Approval'])

@section('content')
    <x-page-head parent="Timesheets" title="Approval" sub="Each day is approved by the supervisor, then the engineer, then the final approver" :export="true" />

    <style>
        .ap-card { border: none; border-radius: 14px; box-shadow: 0 1px 3px rgba(15,42,67,0.06); }
        .ap-table { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 13px; }
        .ap-table thead th {
            background: var(--ui-raised); color: var(--ui-text-2); font-weight: 700; padding: 10px 14px;
            border-bottom: 1px solid var(--ui-border); white-space: nowrap; text-transform: uppercase; font-size: 11px; letter-spacing: 0.03em;
        }
        .ap-table tbody td { padding: 10px 14px; border-bottom: 1px solid var(--ui-border); vertical-align: middle; }
        .ap-table tbody tr:hover { background: var(--ui-raised); }

        /* soft tinted pills, same as every other status badge in the system */
        .ap-pill { display: inline-block; padding: 4px 12px; border-radius: 6px; font-size: 12px; font-weight: 500; min-width: 100px; text-align: center;
            background: color-mix(in srgb, var(--c) 10%, transparent); color: color-mix(in srgb, var(--c) 86%, var(--ui-text));
            box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--c) 38%, transparent); }
        html[data-bs-theme="dark"] .ap-pill { background: color-mix(in srgb, var(--c) 14%, transparent); color: color-mix(in srgb, var(--c) 52%, #fff);
            box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--c) 50%, transparent); }
        .ap-shift-morning { --c: #2E5AAC; }
        .ap-shift-evening { --c: #9B59B6; }
        .ap-shift-night { --c: #5B6478; }
        .ap-shift-default { --c: #8792a2; }

        .ap-status-pending { --c: #E08A00; }
        .ap-status-supervisor_approved { --c: #17A2B8; }
        .ap-status-engineer_approved { --c: #2E5AAC; }
        .ap-status-manager_approved { --c: #2E9E5B; }
        .ap-status-rejected { --c: #D64545; }

        .ap-ot-pill { background: rgba(214,69,69,0.10); color: #D64545; font-weight: 700; font-size: 11px; padding: 3px 10px; border-radius: 6px; }
        .ap-hot-pill { background: rgba(23,162,184,0.12); color: #138496; font-weight: 700; font-size: 11px; padding: 3px 10px; border-radius: 6px; white-space: nowrap; }
        .ap-holiday-note { font-size: 10.5px; color: #138496; font-weight: 600; }
        .ap-employee-cell { display: flex; align-items: center; gap: 10px; }
        .ap-employee-avatar { width: 30px; height: 30px; border-radius: 50%; object-fit: cover; }
        .ap-employee-toggle { cursor: pointer; }
        .ap-employee-toggle:hover .fw-semibold { color: var(--ui-accent); text-decoration: underline; }
        .ap-chevron { transition: transform .15s ease; color: var(--ui-muted); }
        .ap-row-open .ap-chevron { transform: rotate(90deg); }
        .ap-detail-row > td { background: var(--ui-raised); padding: 0 14px 14px 56px !important; }
        .ap-detail-table { width: 100%; font-size: 12px; border-collapse: collapse; }
        .ap-detail-table th { color: var(--ui-muted); font-weight: 600; padding: 8px 10px; border-bottom: 1px solid var(--ui-border); white-space: nowrap; }
        .ap-detail-table td { padding: 7px 10px; border-bottom: 1px solid var(--ui-border); }
        .ap-bulk-bar { display: flex; align-items: center; gap: 10px; }
        .ap-bulk-bar .btn { white-space: nowrap; }

        /* phones: the chain as an even 3-step bar, the card header on two tidy rows */
        @media (max-width: 575.98px) {
            .ap-card .card-header { flex-wrap: wrap; gap: 10px; }
            .ap-card .card-header .card-title { flex: 1 1 100%; }
            .ap-card .ap-scope { display: block; margin-top: 2px; }
            .ap-bulk-bar { flex: 1 1 100%; justify-content: space-between; }
        }
    </style>

    {{-- Approval stage selection; the table filters (technician, month, status) live in the column headings --}}
    @php
        $technicianOptions = $technicians->mapWithKeys(fn($t) => [$t->id => $t->name . ($t->employee_id ? ' (' . $t->employee_id . ')' : '')])->all();
        $monthOptions = ['current' => 'Current Month', 'previous' => 'Previous Month', 'both' => 'Both'];
        $statusOptions = [
            'pending' => 'Awaiting Supervisor',
            'supervisor_approved' => 'Awaiting Engineer',
            'engineer_approved' => 'Awaiting ' . $user->type,
            'manager_approved' => 'Fully Approved',
            'rejected' => 'Rejected',
        ];
    @endphp
    <div class="ss-bar ap-bar">
        <div class="ap-chain">
            @foreach (['supervisor' => ['Supervisor', 'user-check'], 'engineer' => ['Engineer', 'settings'], 'manager' => [$isAdminOverride ? $user->type : 'Final Approval', 'shield']] as $key => [$name, $icon])
                @if ($isAdminOverride)
                    <a href="{{ route('admin.timesheet-approval.index', ['view_as' => $key]) }}" class="ap-chain-step {{ $stage === $key ? 'active' : '' }}" title="See the {{ $name }} step"><x-ui-icon :name="$icon" size="15" /> {{ $name }}</a>
                @else
                    <span class="ap-chain-step {{ $stage === $key ? 'active' : '' }}"><x-ui-icon :name="$icon" size="15" /> {{ $name }}</span>
                @endif
                @unless ($loop->last)<x-ui-icon name="chevron-right" size="14" class="ap-chain-arrow" />@endunless
            @endforeach
        </div>
        <form method="GET" action="{{ route('admin.timesheet-approval.index') }}" id="filterForm" class="ap-stage-form">
            @if ($isAdminOverride)<input type="hidden" name="view_as" value="{{ $stage }}">@endif
            @if ($stage === 'engineer')
                <select name="supervisor_id" class="form-select form-select-sm filter-auto" aria-label="Supervisor">
                    <option value="">Select Supervisor</option>
                    @foreach ($supervisors as $supervisor)
                        <option value="{{ $supervisor->id }}" @selected(request('supervisor_id') == $supervisor->id)>{{ $supervisor->name }}</option>
                    @endforeach
                </select>
            @elseif ($stage === 'supervisor' && ! $isAdminOverride)
                <span class="text-muted small">Engineer: <strong>{{ optional($engineers->first())->name ?? 'Not assigned' }}</strong></span>
            @endif
            @if (request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
        </form>
    </div>

    <x-active-filters :filters="[
        'technician_id' => ['Technician', $technicianOptions],
        'month_filter' => ['Month', $monthOptions],
        'status_filter' => ['Status', $statusOptions],
    ]" :keep="['view_as', 'supervisor_id']" />

    {{-- Rev 8: approved leave in this period — these days have no timesheet and are not counted as worked --}}
    @php
        $leaveRows = \App\Models\LeaveRequest::with('technician:id,name')
            ->whereIn('technician_id', request('technician_id') ? [request('technician_id')] : $technicians->pluck('id'))
            ->where('status', 'approved')
            ->whereDate('end_date', '>=', now()->subMonthNoOverflow()->startOfMonth())
            ->whereDate('start_date', '<=', now()->endOfMonth())
            ->orderBy('start_date')->get();
    @endphp
    @if ($leaveRows->isNotEmpty())
        <div class="alert d-flex flex-wrap align-items-center gap-2 mb-3" style="background: rgba(122,111,208,0.08); border: 1px solid rgba(122,111,208,0.25); border-radius: 10px;">
            <strong style="color:#7A6FD0;">On leave (not counted as worked):</strong>
            @foreach ($leaveRows as $lv)
                <span class="badge" style="background: rgba(122,111,208,0.14); color:#5b51b0; font-weight:600;">
                    {{ optional($lv->technician)->name }} · {{ $lv->start_date->format('d M') }}{{ $lv->days > 1 ? ' – ' . $lv->end_date->format('d M') : '' }} ({{ $lv->leave_type }})
                </span>
            @endforeach
        </div>
    @endif

    {{-- Timesheet table --}}
    <div class="card ap-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="card-title mb-0">
                <iconify-icon icon="solar:calendar-mark-outline" style="margin-right:6px;"></iconify-icon>
                Daily Timesheet
                @if(!request('technician_id'))
                    <span class="text-muted small fw-normal ap-scope">— all technicians in view</span>
                @endif
            </h6>
            <div class="ap-bulk-bar">
                <span class="text-muted small text-nowrap">{{ $records->count() }} {{ \Illuminate\Support\Str::plural('record', $records->count()) }}</span>
                <button type="button" id="bulkApproveBtn" class="btn btn-sm btn-success" disabled>
                    <iconify-icon icon="solar:check-circle-outline"></iconify-icon>
                    <span>Approve selected (<span id="selectedCount">0</span>)</span>
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="ap-table">
                <thead>
                    <tr>
                        <th style="width:36px;">
                            <input type="checkbox" class="form-check-input" id="selectAll" title="Select all days you can approve">
                        </th>
                        <th>No</th>
                        <th><x-th-filter label="Employee" name="technician_id" type="select" :options="$technicianOptions" /></th>
                        <th>Shift</th>
                        <th>
                            @if($isAdminOverride)
                                <x-th-filter label="Date" name="month_filter" type="select" :options="$monthOptions" />
                            @else
                                Date
                            @endif
                        </th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Hours</th>
                        <th>OT / HOT</th>
                        <th>
                            @if($isAdminOverride)
                                <x-th-filter label="Status" name="status_filter" type="select" :options="$statusOptions" />
                            @else
                                Status
                            @endif
                        </th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        @php
                            $shiftClassMap = ['Morning' => 'ap-shift-morning', 'Evening' => 'ap-shift-evening', 'Night' => 'ap-shift-night'];
                            $shiftName = optional($record->shift)->name;
                            $shiftClass = $shiftClassMap[$shiftName] ?? 'ap-shift-default';

                            $statusLabelMap = [
                                'pending' => 'Awaiting Supervisor',
                                'supervisor_approved' => 'Awaiting Engineer',
                                'engineer_approved' => 'Awaiting ' . $user->type,
                                'manager_approved' => 'Fully Approved',
                                'rejected' => 'Rejected',
                            ];
                            $statusLabel = $statusLabelMap[$record->approval_status] ?? 'Unknown';

                            $expectedStatus = ['supervisor' => 'pending', 'engineer' => 'supervisor_approved', 'manager' => 'engineer_approved'][$stage] ?? null;
                            $canAct = $record->approval_status === $expectedStatus;
                        @endphp
                        <tr id="ap-row-{{ $record->id }}">
                            <td>
                                @if($canAct)
                                    <input type="checkbox" class="form-check-input row-check" value="{{ $record->id }}">
                                @endif
                            </td>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <div class="ap-employee-cell ap-employee-toggle" data-target="ap-detail-{{ $record->id }}"
                                    title="Show every unit worked on this day">
                                    <iconify-icon icon="solar:alt-arrow-right-outline" class="ap-chevron"></iconify-icon>
                                    <img src="{{ user_avatar(optional($record->technician)->image_path, optional($record->technician)->name) }}"
                                        class="ap-employee-avatar" alt="">
                                    <div>
                                        <div class="fw-semibold">{{ optional($record->technician)->name ?? '—' }}</div>
                                        @if(optional($record->technician)->employee_id)
                                            <div class="text-muted" style="font-size:11px;">{{ $record->technician->employee_id }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($shiftName)
                                    <span class="ap-pill {{ $shiftClass }}">{{ $shiftName }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="fw-semibold">
                                {{ $record->work_date->format('d M Y') }}
                                @if($record->holiday)
                                    <div class="ap-holiday-note">{{ $record->holiday }}</div>
                                @endif
                            </td>
                            <td>{{ $record->check_in_time?->format('h:i A') ?? '—' }}</td>
                            <td>{{ $record->check_out_time?->format('h:i A') ?? '—' }}</td>
                            <td class="fw-semibold">{{ $record->total_hours ?? '—' }}</td>
                            <td>
                                @if($record->holiday && $record->total_hours > 0)
                                    {{-- worked on a holiday: the whole day is HOT, no normal OT --}}
                                    <span class="ap-hot-pill" title="{{ $record->holiday }}">HOT {{ $record->total_hours }}h</span>
                                @elseif($record->ot_hours > 0)
                                    <span class="ap-ot-pill">+{{ $record->ot_hours }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="ap-pill ap-status-{{ $record->approval_status }}">{{ $statusLabel }}</span>
                                @if($record->approval_status === 'rejected' && $record->rejection_reason)
                                    <div class="small text-danger mt-1">{{ $record->rejection_reason }}</div>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($canAct)
                                    <div class="d-flex justify-content-center gap-2">
                                        <button type="button" class="btn btn-sm btn-success approve-btn" data-id="{{ $record->id }}">
                                            <iconify-icon icon="solar:check-circle-outline"></iconify-icon> Approve
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger reject-btn" data-id="{{ $record->id }}">
                                            Reject
                                        </button>
                                    </div>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                        <tr class="ap-detail-row d-none" id="ap-detail-{{ $record->id }}">
                            <td colspan="11">
                                @if(($record->day_jobs ?? collect())->isEmpty())
                                    <p class="text-muted small mb-0 pt-2">No unit activity was recorded for this day.</p>
                                @else
                                    <table class="ap-detail-table">
                                        <thead>
                                            <tr>
                                                <th>Unit</th>
                                                <th>Project</th>
                                                <th>Work Type</th>
                                                <th>Start</th>
                                                <th>Start Location</th>
                                                <th>End</th>
                                                <th>Normal</th>
                                                <th>OT</th>
                                                <th>HOT</th>
                                                <th>Status</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($record->day_jobs as $dayJob)
                                                <tr>
                                                    <td class="fw-semibold">
                                                        {{ optional($dayJob->unit)->identification_no ?? '—' }}
                                                        @if(optional($dayJob->unit)->unit_number)
                                                            <span class="text-muted fw-normal">({{ $dayJob->unit->unit_number }})</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ optional($dayJob->contract)->project_name ?? '—' }}</td>
                                                    <td>{{ ['ppm' => 'Maintenance', 'breakdown' => 'Breakdown', 'repair' => 'Repair', 'casual_job' => 'Casual Job'][$dayJob->job_type] ?? ucfirst($dayJob->job_type) }}</td>
                                                    <td>{{ $dayJob->check_in_time->format('h:i A') }}</td>
                                                    <td>
                                                        @if($dayJob->check_in_lat && $dayJob->check_in_lng)
                                                            <a href="https://www.google.com/maps?q={{ $dayJob->check_in_lat }},{{ $dayJob->check_in_lng }}" target="_blank">View map</a>
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                    <td>{{ $dayJob->check_out_time?->format('h:i A') ?? 'Not finished' }}</td>
                                                    <td>{{ $dayJob->hours && ! $dayJob->hours['holiday'] ? number_format($dayJob->hours['normal'], 2) . 'h' : '—' }}</td>
                                                    <td>{{ $dayJob->hours && $dayJob->hours['ot'] > 0 ? number_format($dayJob->hours['ot'], 2) . 'h' : '—' }}</td>
                                                    <td>{{ $dayJob->hours && $dayJob->hours['hot'] > 0 ? number_format($dayJob->hours['hot'], 2) . 'h' : '—' }}</td>
                                                    <td>
                                                        {{ ucfirst(str_replace('_', ' ', $dayJob->status)) }}
                                                        @if($dayJob->times_adjusted_at)
                                                            <span class="badge" style="background:rgba(240,162,2,0.15); color:#B57900;">Adjusted</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-end">
                                                        @if(is_null($adjustableIds) || in_array($dayJob->assigned_technician_id, $adjustableIds))
                                                            <button type="button" class="btn btn-sm btn-outline-warning py-0 adjust-time-btn"
                                                                data-url="{{ route('admin.tracking.adjust', $dayJob->id) }}"
                                                                data-in="{{ $dayJob->check_in_time->format('Y-m-d\TH:i') }}"
                                                                data-out="{{ $dayJob->check_out_time?->format('Y-m-d\TH:i') }}"
                                                                data-who="{{ optional($record->technician)->name }} — {{ optional($dayJob->unit)->identification_no }}">Adjust</button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted py-5">
                                No timesheet records found for this selection.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.querySelectorAll('.filter-auto').forEach(select => {
            select.addEventListener('change', function() {
                document.getElementById('filterForm').submit();
            });
        });

        // ===== Expand a technician row to see every unit's times for that day =====
        document.querySelectorAll('.ap-employee-toggle').forEach(cell => {
            cell.addEventListener('click', function() {
                const detail = document.getElementById(this.dataset.target);
                detail.classList.toggle('d-none');
                this.closest('tr').classList.toggle('ap-row-open', !detail.classList.contains('d-none'));
            });
        });

        // ===== Select all / selected approval =====
        const rowChecks = Array.from(document.querySelectorAll('.row-check'));
        const selectAll = document.getElementById('selectAll');
        const bulkBtn = document.getElementById('bulkApproveBtn');
        const selectedCount = document.getElementById('selectedCount');

        function refreshSelection() {
            const checked = rowChecks.filter(c => c.checked).length;
            selectedCount.textContent = checked;
            bulkBtn.disabled = checked === 0;
            selectAll.checked = rowChecks.length > 0 && checked === rowChecks.length;
            selectAll.indeterminate = checked > 0 && checked < rowChecks.length;
        }

        selectAll.disabled = rowChecks.length === 0;
        selectAll.addEventListener('change', function() {
            rowChecks.forEach(c => c.checked = this.checked);
            refreshSelection();
        });
        rowChecks.forEach(c => c.addEventListener('change', refreshSelection));

        bulkBtn.addEventListener('click', function() {
            const ids = rowChecks.filter(c => c.checked).map(c => parseInt(c.value));
            if (!ids.length) return;

            Swal.fire({
                title: `Approve ${ids.length} day(s)?`,
                text: 'All selected timesheet days will move to the next approval stage.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#2E9E5B',
                confirmButtonText: 'Yes, approve all'
            }).then((result) => {
                if (!result.isConfirmed) return;
                bulkBtn.disabled = true;

                fetch("{{ route('admin.timesheet-approval.bulk-approve') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ ids })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) ssDialog.done(data.message, 'reload');
                        else ssDialog.alert({ type: 'warning', title: 'Nothing approved', message: data.message }).then(() => location.reload());
                    });
            });
        });

        document.querySelectorAll('.approve-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;

                Swal.fire({
                    title: 'Approve this day?',
                    text: "This will move the timesheet to the next approval stage.",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#2E9E5B',
                    confirmButtonText: 'Yes, approve'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch(`/admin/timesheet-approval/${id}/approve`, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                }
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    ssDialog.done(data.message, 'reload');
                                } else {
                                    ssDialog.alert({ type: 'error', title: 'Not changed', message: data.message || 'Please try again.' });
                                }
                            });
                    }
                });
            });
        });

        document.querySelectorAll('.reject-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;

                Swal.fire({
                    title: 'Reject this day?',
                    input: 'textarea',
                    inputLabel: 'Reason for rejection',
                    inputPlaceholder: 'Explain what needs to be corrected...',
                    showCancelButton: true,
                    confirmButtonColor: '#D64545',
                    confirmButtonText: 'Reject',
                    inputValidator: (value) => {
                        if (!value) return 'A reason is required.';
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch(`/admin/timesheet-approval/${id}/reject`, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({ reason: result.value })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    ssDialog.done(data.message, 'reload');
                                } else {
                                    ssDialog.alert({ type: 'error', title: 'Not changed', message: data.message || 'Please try again.' });
                                }
                            });
                    }
                });
            });
        });
    </script>
    @include('admin.partials.timesheet-adjust-script')
@endsection
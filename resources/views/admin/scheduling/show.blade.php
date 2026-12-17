@extends('layouts.vertical', ['subtitle' => 'PPM Schedule'])

@section('content')
    @php
        $statusMeta = [
            'completed'   => ['Completed', 'st-done'],
            'in_progress' => ['In Progress', 'st-active'],
            'pending'     => ['Pending', 'st-todo'],
            'overdue'     => ['Overdue', 'st-late'],
            'none'        => ['No visit this month', 'st-none'],
            'unscheduled' => ['Not scheduled yet', 'st-none'],
        ];
        $unitStatusOptions = array_map(fn ($m) => $m[0], $statusMeta);
        $unitOptions = $contract->elevatorUnits->mapWithKeys(fn ($u) => [$u->id => $u->identification_no . ($u->unit_number ? ' (' . $u->unit_number . ')' : '')])->all();
        $here = fn (array $query = []) => route('admin.scheduling.show', ['contract' => $contract->id] + $query);

        $scheduledUnits = $totalUnits - $unscheduledCount;
        $byStatus = fn (string $key) => $here(array_filter(['tab' => 'units', 'unit_status' => $tab === 'units' && request('unit_status') === $key ? null : $key]));
        $isOn = fn (string $key) => $tab === 'units' && request('unit_status') === $key;
        $renewal = $contract->renewals->first();
    @endphp

    <x-page-head parent="PPM Schedule" :title="$contract->project_name" :sub="collect([$contract->location, $contract->contract_number ? 'Contract ' . $contract->contract_number : null])->filter()->implode(' · ')">
        <a href="{{ route('admin.scheduling.index') }}" class="btn btn-sm btn-outline-secondary"><x-ui-icon name="arrow-left" size="15" stroke="2.2" /> Back to List</a>
        @if ($unscheduledCount > 0)
            <a href="{{ route('admin.scheduling.create', $contract->id) }}" class="btn btn-sm btn-primary"><x-ui-icon name="calendar" size="15" stroke="2.2" />
                Schedule {{ $unscheduledCount }} {{ \Illuminate\Support\Str::plural('Unit', $unscheduledCount) }}</a>
        @endif
    </x-page-head>

    {{-- Who looks after this project, and how far the planning is --}}
    <div class="ss-facts">
        <div class="ss-fact">
            <span>Units scheduled</span>
            <b>{{ $scheduledUnits }} of {{ $totalUnits }}</b>
            <span class="ss-stat-bar"><i style="width: {{ $totalUnits ? round($scheduledUnits / $totalUnits * 100) : 0 }}%; --t: {{ $unscheduledCount > 0 ? 'var(--ui-accent)' : 'var(--ui-green)' }};"></i></span>
        </div>
        <div class="ss-fact"><span>Engineer</span><b>{{ optional($contract->engineer)->name ?? '—' }}</b></div>
        <div class="ss-fact"><span>Supervisor</span><b>{{ optional($contract->supervisor)->name ?? '—' }}</b></div>
        <div class="ss-fact"><span>Route</span><b>{{ optional($contract->route)->route_no ?? '—' }}</b></div>
        <div class="ss-fact"><span>First visit</span><b>{{ $firstVisit ? \Illuminate\Support\Carbon::parse($firstVisit)->format('d M Y') : '—' }}</b></div>
        <div class="ss-fact">
            <span>Contract ends</span><b>{{ optional($contract->contract_end_date)->format('d M Y') ?? '—' }}</b>
            @if ($renewal)<small title="Latest renewal: {{ $renewal->new_start_date->format('d M Y') }} – {{ $renewal->new_end_date->format('d M Y') }}">Renewed {{ $contract->renewals->count() }}×</small>@endif
        </div>
    </div>

    {{-- This month, unit by unit; click a figure to see those units --}}
    <h5 class="ss-section">{{ now()->format('F Y') }} <span>units by visit status</span></h5>
    <x-stats :items="[
        ['label' => 'Completed', 'value' => $unitStatusCounts['completed'], 'icon' => 'check-circle', 'status' => 'completed', 'url' => $byStatus('completed'), 'active' => $isOn('completed')],
        ['label' => 'In Progress', 'value' => $unitStatusCounts['in_progress'], 'icon' => 'activity', 'status' => 'in_progress', 'url' => $byStatus('in_progress'), 'active' => $isOn('in_progress')],
        ['label' => 'Pending', 'value' => $unitStatusCounts['pending'], 'icon' => 'clock', 'status' => 'pending', 'url' => $byStatus('pending'), 'active' => $isOn('pending')],
        ['label' => 'Overdue', 'value' => $unitStatusCounts['overdue'], 'icon' => 'alert', 'status' => 'overdue', 'url' => $byStatus('overdue'), 'active' => $isOn('overdue')],
        ['label' => 'No visit', 'value' => $unitStatusCounts['none'], 'icon' => 'calendar', 'status' => 'none', 'url' => $byStatus('none'), 'active' => $isOn('none'), 'title' => 'Scheduled units with no visit this month'],
        ['label' => 'Not scheduled', 'value' => $unitStatusCounts['unscheduled'], 'icon' => 'x-circle', 'status' => 'none', 'url' => $byStatus('unscheduled'), 'active' => $isOn('unscheduled')],
    ]" />

    <div class="ss-bar">
        <div class="ss-tabs">
            <a href="{{ $here(['tab' => 'units']) }}" class="{{ $tab === 'units' ? 'active' : '' }}">Units <i>{{ $totalUnits }}</i></a>
            <a href="{{ $here(['tab' => 'visits']) }}" class="{{ $tab === 'visits' ? 'active' : '' }}">Visits <i>{{ $totalJobsCount }}</i></a>
            <a href="{{ $here(['tab' => 'history']) }}" class="{{ $tab === 'history' ? 'active' : '' }}">History <i>{{ $batches->count() }}</i></a>
        </div>
        @if ($tab === 'visits' && ! request('from') && ! request('to'))
            <div class="ss-tabs ms-md-auto">
                @foreach (['past' => 'Up to this month', 'upcoming' => 'Upcoming', 'all' => 'All'] as $key => $name)
                    <a href="{{ $here(array_filter(['tab' => 'visits', 'unit_id' => request('unit_id'), 'range' => $key])) }}" class="{{ $range === $key ? 'active' : '' }}">{{ $name }}</a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- the column filters belong to this form --}}
    <form method="GET" action="{{ $here() }}" id="filterForm">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @if ($tab === 'visits' && request('range'))<input type="hidden" name="range" value="{{ $range }}">@endif
    </form>

    @if ($tab === 'units')
        <x-active-filters :filters="['unit_search' => 'Unit', 'unit_status' => ['This month', $unitStatusOptions]]" :keep="['tab']" />
        <div class="card">
            <div class="table-responsive">
                <table class="sched-table">
                    <thead>
                        <tr>
                            <th><x-th-filter label="Unit" name="unit_search" placeholder="Unit ID or unit no" /></th>
                            <th>Type</th>
                            <th><x-th-filter label="This Month" name="unit_status" type="select" :options="$unitStatusOptions" /></th>
                            <th>Visit Date</th>
                            <th>Next Visit</th>
                            <th>Visits Done</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unitSummaries as $summary)
                            <tr>
                                <td><span class="fw-semibold">{{ $summary->unit->identification_no }}</span>
                                    @if ($summary->unit->unit_number)<span class="text-muted">({{ $summary->unit->unit_number }})</span>@endif</td>
                                <td>{{ collect([$summary->unit->unit_type, $summary->unit->brand])->filter()->implode(' · ') ?: '—' }}</td>
                                <td><span class="ui-tint st-pill {{ $statusMeta[$summary->status][1] }}">{{ $statusMeta[$summary->status][0] }}</span></td>
                                <td>
                                    @if ($summary->currentJob)
                                        {{ $summary->currentJob->scheduled_date->format('d M Y') }}
                                        @if ($summary->overdueDays)
                                            <div class="sched-late">{{ $summary->overdueDays }} {{ \Illuminate\Support\Str::plural('day', $summary->overdueDays) }} late</div>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $summary->nextVisit?->scheduled_date->format('d M Y') ?? '—' }}</td>
                                <td>
                                    @if ($summary->visits)
                                        <div class="sched-done"><span class="ss-stat-bar"><i style="width: {{ round($summary->done / $summary->visits * 100) }}%; --t: var(--ui-green);"></i></span> {{ $summary->done }} / {{ $summary->visits }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="sched-acts">
                                        @if ($summary->removable)
                                            <button type="button" class="btn btn-sm btn-outline-danger unschedule-unit-btn"
                                                data-url="{{ route('admin.scheduling.units.unschedule', [$contract->id, $summary->unit->id]) }}"
                                                data-unit="{{ $summary->unit->identification_no }}"
                                                title="Remove this unit's {{ $summary->removable }} {{ \Illuminate\Support\Str::plural('visit', $summary->removable) }} not started yet">Unschedule</button>
                                        @endif
                                        @if ($summary->visits)
                                            <a href="{{ $here(['tab' => 'visits', 'unit_id' => $summary->unit->id]) }}" class="btn btn-sm btn-outline-primary" title="See all visits of this unit">Visits</a>
                                        @endif
                                        @if (! $summary->visits)<span class="text-muted">—</span>@endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-5">No units match this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($unitSummaries->hasPages())<div class="d-flex justify-content-end mt-3">{{ $unitSummaries->links() }}</div>@endif

    @elseif ($tab === 'visits')
        <x-active-filters :filters="['unit_id' => ['Unit', $unitOptions], 'from' => 'From', 'to' => 'To']" :keep="['tab']" />
        <div class="card">
            <div class="table-responsive">
                <table class="sched-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th><x-th-filter label="Unit" name="unit_id" type="select" :options="$unitOptions" /></th>
                            <th><x-th-filter label="Scheduled Date" type="daterange" from="from" to="to" /></th>
                            <th>Technician</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($visibleJobs as $index => $job)
                            @php
                                $moved = $job->reschedules->first();
                            @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td><span class="fw-semibold">{{ optional($job->unit)->identification_no ?? '—' }}</span>
                                    @if (optional($job->unit)->unit_number)<span class="text-muted">({{ $job->unit->unit_number }})</span>@endif</td>
                                <td>
                                    {{ $job->scheduled_date->format('d M Y') }} <span class="text-muted">{{ $job->scheduled_date->format('D') }}</span>
                                    @foreach ($visitWarnings[$job->id] ?? [] as $warning)
                                        <span class="visit-warn ms-1" title="The date is kept — reschedule if needed"><x-ui-icon name="alert" size="12" stroke="2.4" /> {{ $warning }}</span>
                                    @endforeach
                                    @if ($moved)<div class="sched-moved">Moved from {{ $moved->old_date->format('d M Y') }}</div>@endif
                                </td>
                                <td>{{ $job->technicianLabel() }}</td>
                                <td><x-job-status :job="$job" /></td>
                                <td class="text-end">
                                    <div class="sched-acts">
                                        @if (! $job->hasStarted())
                                            @if ($moved)
                                                <button type="button" class="btn btn-sm btn-outline-secondary undo-reschedule-btn"
                                                    data-url="{{ route('admin.scheduling.jobs.undo-reschedule', $job->id) }}"
                                                    data-date="{{ $moved->old_date->format('d M Y') }}"
                                                    title="Move back to {{ $moved->old_date->format('d M Y') }}"><x-ui-icon name="undo" size="14" stroke="2.2" /> Undo</button>
                                            @endif
                                            <button type="button" class="btn btn-sm btn-outline-primary reschedule-btn"
                                                data-url="{{ route('admin.scheduling.jobs.reschedule', $job->id) }}"
                                                data-date="{{ $job->scheduled_date->format('Y-m-d') }}"
                                                data-unit="{{ optional($job->unit)->identification_no }}"
                                                title="Move this visit to another date">Reschedule</button>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">
                                {{ $isFiltering ? 'No visits found for this filter.' : ($range === 'upcoming' ? 'No upcoming visits.' : 'No visits yet.') }}
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @else
        {{-- every "Schedule PPM" submit, each can be undone --}}
        <div class="ss-note"><x-ui-icon name="info" size="16" />
            <span>Scheduled the wrong units, date or technician? <strong>Undo</strong> removes the visits of that submit which have not been started.</span>
        </div>
        <div class="card">
            <div class="table-responsive">
                <table class="sched-table">
                    <thead>
                        <tr>
                            <th>Scheduled On</th>
                            <th>By</th>
                            <th>Technician</th>
                            <th>Units</th>
                            <th>Visits</th>
                            <th>First Visit</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($batches as $batch)
                            @php $pendingVisits = $batch->visits - $batch->started; @endphp
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($batch->created_at)->format('d M Y, h:i A') }}</td>
                                <td>{{ $batchPeople[$batch->assigned_by] ?? '—' }}</td>
                                <td>{{ $batchPeople[$batch->technician_id] ?? 'Route technicians' }}</td>
                                <td>{{ $batch->units }}</td>
                                <td>{{ $batch->visits }} @if ($batch->started > 0)<span class="text-muted">({{ $batch->started }} started)</span>@endif</td>
                                <td>{{ \Carbon\Carbon::parse($batch->first_visit)->format('d M Y') }}</td>
                                <td class="text-end">
                                    @if ($pendingVisits > 0)
                                        <button type="button" class="btn btn-sm btn-outline-danger undo-batch-btn"
                                            data-url="{{ route('admin.scheduling.batches.undo', [$contract->id, $batch->schedule_batch]) }}"
                                            data-pending="{{ $pendingVisits }}" data-started="{{ $batch->started }}"><x-ui-icon name="undo" size="14" stroke="2.2" /> Undo</button>
                                    @else
                                        <span class="text-muted">All started</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-5">Nothing has been scheduled from the office yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <script>

        function postAction(url, body) {
            return fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(body || {})
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    ssDialog.done(data.message, 'reload');
                } else {
                    ssDialog.errors(data.message || Object.values(data.errors || {}).flat(), 'Not changed');
                }
            });
        }

        // ===== Reschedule one visit =====
        document.querySelectorAll('.reschedule-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const url = this.dataset.url;
                Swal.fire({
                    title: 'Reschedule visit',
                    html: `<p class="small text-muted mb-2">Unit ${this.dataset.unit || ''} — choose the new visit date.</p>
                           <input type="date" id="swalNewDate" class="form-control mb-2" value="${this.dataset.date}"
                               min="{{ $contract->contract_start_date->format('Y-m-d') }}" max="{{ $contract->contract_end_date->format('Y-m-d') }}">
                           <input type="text" id="swalReason" class="form-control" maxlength="255" placeholder="Reason (optional, e.g. customer requested)">`,
                    showCancelButton: true,
                    confirmButtonText: 'Move visit',
                    preConfirm: () => {
                        const date = document.getElementById('swalNewDate').value;
                        if (!date) { Swal.showValidationMessage('Please pick a date.'); return false; }
                        return { scheduled_date: date, reason: document.getElementById('swalReason').value };
                    }
                }).then(result => {
                    if (result.isConfirmed) postAction(url, result.value);
                });
            });
        });

        // ===== Undo the last reschedule =====
        document.querySelectorAll('.undo-reschedule-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const url = this.dataset.url;
                Swal.fire({
                    title: 'Undo reschedule?',
                    text: `The visit will move back to ${this.dataset.date}.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, move it back'
                }).then(result => { if (result.isConfirmed) postAction(url); });
            });
        });

        // ===== Undo a whole scheduling submit =====
        document.querySelectorAll('.undo-batch-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const url = this.dataset.url;
                const started = parseInt(this.dataset.started);
                Swal.fire({
                    title: 'Undo this schedule?',
                    text: `${this.dataset.pending} upcoming visit(s) will be removed.` +
                        (started > 0 ? ` ${started} visit(s) already started will be kept.` : '') +
                        ' The units can then be scheduled again.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, undo'
                }).then(result => { if (result.isConfirmed) postAction(url); });
            });
        });

        // ===== Unschedule one unit =====
        document.querySelectorAll('.unschedule-unit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const url = this.dataset.url;
                Swal.fire({
                    title: `Unschedule ${this.dataset.unit}?`,
                    text: 'All upcoming visits for this unit will be removed (started/completed visits are kept). You can then schedule it again.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, unschedule'
                }).then(result => { if (result.isConfirmed) postAction(url); });
            });
        });

    </script>
@endsection
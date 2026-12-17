@extends('layouts.vertical', ['subtitle' => 'Job Detail'])

@section('content')
    @include('layouts.partials.page-title', ['title' => 'Timesheets', 'subtitle' => 'Job Detail'])

    @php
        $typeLabel = ['ppm' => 'Maintenance', 'breakdown' => 'Breakdown', 'repair' => 'Repair', 'casual_job' => 'Casual Job'][$job->job_type] ?? ucfirst(str_replace('_', ' ', $job->job_type));
        $typeIcon = ['ppm' => 'solar:calendar-linear', 'breakdown' => 'solar:danger-triangle-linear', 'repair' => 'solar:settings-linear', 'casual_job' => 'solar:case-minimalistic-linear'][$job->job_type] ?? 'solar:clipboard-list-linear';
        $attendance = $job->attendance;
        $normalHours = $attendance ? max(0, ($attendance->total_hours ?? 0) - ($attendance->ot_hours ?? 0)) : null;

        // time on site as "1h 05m" / "12 min"
        $mins = ($job->check_in_time && $job->check_out_time) ? (int) $job->check_in_time->diffInMinutes($job->check_out_time) : null;
        $duration = $mins === null ? null : ($mins >= 60 ? intdiv($mins, 60) . 'h ' . str_pad($mins % 60, 2, '0', STR_PAD_LEFT) . 'm' : max(1, $mins) . ' min');

        $dash = '<span class="jd-none">Not set</span>';
        $val = fn ($v) => filled($v) ? e($v) : $dash;

        // details that depend on the kind of work
        $details = match ($job->job_type) {
            'breakdown' => ['Breakdown cause' => $val($job->breakdown_cause), 'Lift after visit' => $val($job->unit_status_after ? ucfirst($job->unit_status_after) : null)],
            'repair' => ['Warranty / contract' => $val($job->warranty_contract), 'Lift after visit' => $val($job->unit_status_after ? ucfirst($job->unit_status_after) : null)],
            'casual_job' => [
                'Repair job no' => $val($job->repair_job_no),
                'Customer' => $val($job->customer_name),
                'Quotation date' => $val($job->quotation_date?->format('d M Y')),
                'Quotation value' => $job->quotation_value ? e(number_format($job->quotation_value, 2)) : $dash,
                'PO status' => $val($job->po_status) . ($job->po_status === 'Received' && $job->po_number ? ' <span class="jd-sub">· ' . e($job->po_number) . ($job->po_received_date ? ', ' . $job->po_received_date->format('d M Y') : '') . '</span>' : ''),
                'Material status' => $val($job->material_status),
                'Site status' => $val($job->site_status),
            ],
            default => [],
        };

        $notes = array_filter([
            'Scope of work' => $job->job_type === 'casual_job' ? $job->scope_of_work : null,
            'Issue description' => $job->description,
            'Immediate action taken' => $job->job_type === 'breakdown' ? $job->immediate_action_taken : null,
            'Work performed' => $job->work_notes,
        ], fn ($v) => filled($v));

        $approvals = $attendance ? [
            ['Supervisor', $attendance->supervisor_approved_at],
            ['Engineer', $attendance->engineer_approved_at],
            ['Manager', $attendance->manager_approved_at],
        ] : [];
    @endphp

    <style>
        .jd-card { border-radius: 14px; }
        .jd-none { color: var(--ui-faint); font-weight: 400; }
        .jd-sub { color: var(--ui-muted); font-weight: 400; font-size: 13px; }
        .jd-label { font-size: 11.5px; font-weight: 500; letter-spacing: .04em; text-transform: uppercase; color: var(--ui-muted); margin: 0 0 4px; }

        /* summary */
        .jd-hero { padding: 20px 22px 0; }
        .jd-hero-top { display: flex; gap: 14px; align-items: flex-start; }
        .jd-hero-icon { width: 46px; height: 46px; flex: none; border-radius: 13px; display: flex; align-items: center; justify-content: center;
            background: var(--ui-raised); border: 1px solid var(--ui-border); color: var(--ui-text); font-size: 22px; }
        .jd-eyebrow { font-size: 12.5px; color: var(--ui-muted); margin: 0 0 3px; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .jd-eyebrow b { color: var(--ui-text); font-weight: 600; }
        .jd-title { font-size: 19px; font-weight: 600; letter-spacing: -.015em; margin: 0; color: var(--ui-text); line-height: 1.3; }
        .jd-hero-tags { margin-left: auto; display: flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end; }
        .jd-type { display: inline-flex; align-items: center; height: 26px; padding: 0 10px; border-radius: 8px; font-size: 12px; font-weight: 500;
            color: var(--ui-text); background: var(--ui-raised); border: 1px solid var(--ui-border); }
        .jd-facts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin: 18px -22px 0; border-top: 1px solid var(--ui-border); }
        .jd-fact { padding: 14px 22px; min-width: 0; }
        .jd-fact + .jd-fact { border-left: 1px solid var(--ui-border); }
        .jd-fact-val { font-size: 14.5px; font-weight: 600; color: var(--ui-text); display: flex; align-items: center; gap: 8px; min-width: 0; }
        .jd-fact-val span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .jd-fact-val img { width: 24px; height: 24px; border-radius: 50%; object-fit: cover; flex: none; }
        @media (max-width: 767.98px) {
            .jd-facts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .jd-fact:nth-child(3) { border-left: 0; }
            .jd-fact:nth-child(n+3) { border-top: 1px solid var(--ui-border); }
            .jd-hero-top { flex-wrap: wrap; }
            .jd-hero-tags { margin-left: 0; width: 100%; justify-content: flex-start; order: 3; }
        }

        /* visit track */
        .jd-visit { display: grid; grid-template-columns: 1fr auto 1fr; gap: 14px; align-items: center; }
        .jd-stop { display: flex; gap: 12px; align-items: flex-start; min-width: 0; }
        .jd-stop:last-child { justify-content: flex-end; text-align: right; flex-direction: row-reverse; }
        .jd-stop-dot { width: 34px; height: 34px; flex: none; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 17px;
            color: var(--c); background: color-mix(in srgb, var(--c) 12%, transparent); }
        .jd-stop.is-off .jd-stop-dot { color: var(--ui-faint); background: var(--ui-raised); }
        .jd-stop-time { font-size: 16px; font-weight: 600; color: var(--ui-text); font-variant-numeric: tabular-nums; line-height: 1.2; }
        .jd-stop-date { font-size: 12.5px; color: var(--ui-muted); }
        .jd-map { display: inline-flex; align-items: center; gap: 4px; font-size: 12.5px; margin-top: 4px; color: var(--ui-text-2, var(--ui-muted)); text-decoration: none; }
        .jd-map:hover { color: var(--ui-text); text-decoration: underline; }
        .jd-link { position: relative; min-width: 110px; display: flex; justify-content: center; }
        .jd-link::before { content: ""; position: absolute; left: 0; right: 0; top: 50%; border-top: 2px dashed var(--ui-border-strong); }
        .jd-link span { position: relative; padding: 4px 12px; border-radius: 99px; background: var(--ui-raised); border: 1px solid var(--ui-border);
            font-size: 12px; font-weight: 600; color: var(--ui-text); white-space: nowrap; display: inline-flex; align-items: center; gap: 5px; }
        @media (max-width: 575.98px) {
            .jd-visit { grid-template-columns: 1fr; }
            .jd-stop:last-child { justify-content: flex-start; text-align: left; flex-direction: row; }
            .jd-link { justify-content: flex-start; min-width: 0; }
            .jd-link::before { display: none; }
        }

        /* details */
        .jd-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px 24px; }
        @media (max-width: 767.98px) { .jd-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .jd-grid dd { margin: 0; font-size: 14px; font-weight: 500; color: var(--ui-text); }
        .jd-note + .jd-note { margin-top: 16px; }
        .jd-note p:not(.jd-label) { margin: 0; padding: 12px 14px; border-radius: 10px; background: var(--ui-raised); border: 1px solid var(--ui-border);
            font-size: 14px; line-height: 1.55; color: var(--ui-text); white-space: pre-line; }
        .jd-divider { border-top: 1px solid var(--ui-border); margin: 20px 0; }
        .jd-chip { display: inline-flex; align-items: center; height: 26px; padding: 0 10px; border-radius: 8px; font-size: 12.5px; margin: 0 6px 6px 0;
            background: var(--ui-raised); border: 1px solid var(--ui-border); color: var(--ui-text); }
        .jd-file { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border: 1px solid var(--ui-border); border-radius: 10px; text-decoration: none; color: var(--ui-text); }
        .jd-file:hover { background: var(--ui-hover); color: var(--ui-text); }
        .jd-file-icon { width: 34px; height: 34px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: var(--ui-raised); font-size: 18px; }

        /* timesheet */
        .jd-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border: 1px solid var(--ui-border); border-radius: 12px; overflow: hidden; }
        .jd-stat { padding: 12px 16px; }
        .jd-stat + .jd-stat { border-left: 1px solid var(--ui-border); }
        .jd-stat-val { font-size: 17px; font-weight: 600; color: var(--ui-text); font-variant-numeric: tabular-nums; }
        .jd-stat-val.is-ot { color: var(--ui-red, #D64545); }
        .jd-steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-top: 18px; }
        .jd-step { position: relative; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 6px; }
        .jd-step + .jd-step::before { content: ""; position: absolute; top: 15px; right: 50%; width: 100%; height: 2px; margin-right: 17px;
            background: var(--ui-border); }
        .jd-step.is-ok + .jd-step.is-ok::before { background: var(--ui-green); }
        .jd-step-dot { position: relative; z-index: 1; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px;
            background: var(--ui-surface, #fff); border: 2px solid var(--ui-border-strong); color: var(--ui-faint); }
        .jd-step.is-ok .jd-step-dot { background: var(--ui-green); border-color: var(--ui-green); color: #fff; }
        .jd-step-name { font-size: 13px; font-weight: 600; color: var(--ui-text); }
        .jd-step-when { font-size: 12px; color: var(--ui-muted); }
        .jd-step:not(.is-ok) .jd-step-when { color: var(--ui-amber, #C98200); }

        @media (min-width: 768px) { .jd-side { position: sticky; top: 86px; } }
    </style>

    <div class="row">
        <div class="col-lg-8">
            {{-- summary --}}
            <div class="card jd-card overflow-hidden">
                <div class="jd-hero">
                    <div class="jd-hero-top">
                        <div class="jd-hero-icon"><iconify-icon icon="{{ $typeIcon }}"></iconify-icon></div>
                        <div class="min-w-0">
                            <p class="jd-eyebrow">
                                <b>Unit {{ optional($job->unit)->identification_no ?? '—' }}</b>
                                @if ($job->job_code)<span>· {{ $job->job_code }}</span>@endif
                                @if (optional($job->contract)->location)<span>· {{ $job->contract->location }}</span>@endif
                            </p>
                            <h4 class="jd-title">{{ optional($job->contract)->project_name ?? 'Unknown project' }}</h4>
                        </div>
                        <div class="jd-hero-tags">
                            <span class="jd-type">{{ $typeLabel }}</span>
                            <x-job-status :job="$job" />
                        </div>
                    </div>
                    <div class="jd-facts">
                        <div class="jd-fact">
                            <p class="jd-label">Technician</p>
                            <div class="jd-fact-val">
                                @if ($job->technician)<img src="{{ user_avatar($job->technician->image_path, $job->technician->name) }}" alt="">@endif
                                <span>{{ optional($job->technician)->name ?? '—' }}</span>
                            </div>
                        </div>
                        <div class="jd-fact">
                            <p class="jd-label">Assigned by</p>
                            <div class="jd-fact-val"><span>{{ optional($job->assignedBy)->name ?? 'System' }}</span></div>
                        </div>
                        <div class="jd-fact">
                            <p class="jd-label">Visit date</p>
                            <div class="jd-fact-val"><span>{{ ($job->check_in_time ?? $job->scheduled_date)?->format('d M Y') ?? '—' }}</span></div>
                        </div>
                        <div class="jd-fact">
                            <p class="jd-label">Time on site</p>
                            <div class="jd-fact-val"><span>{!! $duration ?? '<span class="jd-none">' . ($job->check_in_time ? 'In progress' : 'Not started') . '</span>' !!}</span></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- visit: check-in → check-out --}}
            <div class="card jd-card">
                <div class="card-header"><h6 class="card-title mb-0">Visit</h6></div>
                <div class="card-body">
                    <div class="jd-visit">
                        <div class="jd-stop {{ $job->check_in_time ? '' : 'is-off' }}" style="--c: var(--st-active, #2A6BD1);">
                            <span class="jd-stop-dot"><iconify-icon icon="solar:login-3-linear"></iconify-icon></span>
                            <div class="min-w-0">
                                <p class="jd-label">Check-in</p>
                                @if ($job->check_in_time)
                                    <div class="jd-stop-time">{{ $job->check_in_time->format('h:i A') }}</div>
                                    <div class="jd-stop-date">{{ $job->check_in_time->format('D, d M Y') }}</div>
                                    @if ($job->check_in_lat)
                                        <a class="jd-map" href="https://www.google.com/maps?q={{ $job->check_in_lat }},{{ $job->check_in_lng }}" target="_blank" rel="noopener"><iconify-icon icon="solar:map-point-linear"></iconify-icon>View on map</a>
                                    @endif
                                @else
                                    <div class="jd-stop-date">Not started yet</div>
                                @endif
                            </div>
                        </div>
                        <div class="jd-link"><span><iconify-icon icon="solar:clock-circle-linear"></iconify-icon>{{ $duration ?? '—' }}</span></div>
                        <div class="jd-stop {{ $job->check_out_time ? '' : 'is-off' }}" style="--c: var(--st-done, #1F9D63);">
                            <span class="jd-stop-dot"><iconify-icon icon="solar:logout-3-linear"></iconify-icon></span>
                            <div class="min-w-0">
                                <p class="jd-label">Check-out</p>
                                @if ($job->check_out_time)
                                    <div class="jd-stop-time">{{ $job->check_out_time->format('h:i A') }}</div>
                                    <div class="jd-stop-date">{{ $job->check_out_time->format('D, d M Y') }}</div>
                                    @if ($job->check_out_lat)
                                        <a class="jd-map" href="https://www.google.com/maps?q={{ $job->check_out_lat }},{{ $job->check_out_lng }}" target="_blank" rel="noopener"><iconify-icon icon="solar:map-point-linear"></iconify-icon>View on map</a>
                                    @endif
                                @else
                                    <div class="jd-stop-date">Not completed yet</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- what was done --}}
            <div class="card jd-card">
                <div class="card-header"><h6 class="card-title mb-0">{{ $typeLabel }} details</h6></div>
                <div class="card-body">
                    @if ($details)
                        <dl class="jd-grid mb-0">
                            @foreach ($details as $label => $html)
                                <div><dt class="jd-label">{{ $label }}</dt><dd>{!! $html !!}</dd></div>
                            @endforeach
                        </dl>
                    @endif

                    @if ($job->job_type === 'casual_job' && $job->quotation_attachment)
                        <a href="{{ storage_asset($job->quotation_attachment) }}" target="_blank" rel="noopener" class="jd-file mt-3">
                            <span class="jd-file-icon"><iconify-icon icon="solar:document-text-linear"></iconify-icon></span>
                            <span class="flex-grow-1"><b class="d-block" style="font-weight:600;">Quotation</b><small class="text-muted">{{ basename($job->quotation_attachment) }}</small></span>
                            <iconify-icon icon="solar:arrow-right-up-linear"></iconify-icon>
                        </a>
                    @endif

                    @if ($details || ($job->job_type === 'casual_job' && $job->quotation_attachment))<div class="jd-divider"></div>@endif

                    @forelse ($notes as $label => $text)
                        <div class="jd-note"><p class="jd-label">{{ $label }}</p><p>{{ $text }}</p></div>
                    @empty
                        <p class="text-muted small mb-0">No notes were written for this visit.</p>
                    @endforelse

                    @if (! empty($job->parts_used))
                        <div class="jd-divider"></div>
                        <p class="jd-label mb-2">Parts used</p>
                        <div>@foreach ($job->parts_used as $part)<span class="jd-chip">{{ $part }}</span>@endforeach</div>
                    @endif
                </div>
            </div>

            {{-- timesheet for the day --}}
            <div class="card jd-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0">Timesheet</h6>
                    @if ($job->check_in_time)<span class="text-muted small">{{ $job->check_in_time->format('D, d M Y') }}</span>@endif
                </div>
                <div class="card-body">
                    @if ($attendance)
                        <div class="jd-stats">
                            <div class="jd-stat"><p class="jd-label">Work shift</p><div class="jd-stat-val">{{ optional($attendance->shift)->name ?? '—' }}</div></div>
                            <div class="jd-stat"><p class="jd-label">Normal time</p><div class="jd-stat-val">{{ $normalHours !== null ? number_format($normalHours, 2) . 'h' : '—' }}</div></div>
                            <div class="jd-stat"><p class="jd-label">Overtime</p><div class="jd-stat-val {{ ($attendance->ot_hours ?? 0) > 0 ? 'is-ot' : '' }}">{{ number_format($attendance->ot_hours ?? 0, 2) }}h</div></div>
                        </div>
                        <div class="jd-steps">
                            @foreach ($approvals as [$who, $at])
                                <div class="jd-step {{ $at ? 'is-ok' : '' }}">
                                    <span class="jd-step-dot"><iconify-icon icon="{{ $at ? 'solar:check-read-linear' : 'solar:clock-circle-linear' }}"></iconify-icon></span>
                                    <span class="jd-step-name">{{ $who }}</span>
                                    <span class="jd-step-when">{{ $at ? 'Approved · ' . \Illuminate\Support\Carbon::parse($at)->format('d M') : 'Waiting' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted small mb-0">No attendance record found for this technician on this day.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="jd-side">
                <x-job-proof :job="$job" />
                <a href="{{ route('admin.tracking.index') }}" class="btn btn-light w-100 mb-3">
                    <iconify-icon icon="solar:arrow-left-linear" class="align-middle me-1"></iconify-icon>Back to Timesheets
                </a>
            </div>
        </div>
    </div>
@endsection

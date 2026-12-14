@extends('layouts.technician', ['subtitle' => 'My timesheet', 'back' => route('technician.profile')])

@section('content')
    <p class="ta-intro">Your working hours for {{ now()->format('F Y') }}.</p>

    <div class="ta-pair">
        <div><span>Total hours</span><strong>{{ number_format($totalHours, 1) }}</strong><small>hrs</small></div>
        <div><span>Overtime</span><strong>{{ number_format($totalOt, 1) }}</strong><small>hrs</small></div>
    </div>

    @if ($records->isEmpty())
        <div class="ta-empty">
            <div class="ta-empty-icon"><x-ui-icon name="clock" /></div>
            <strong>No records yet</strong>
            <p>Your working days this month will appear here.</p>
        </div>
    @else
        <div class="ta-section"><h2>Days</h2></div>
        <div class="ta-list">
            @foreach ($records as $record)
                <div class="ta-item is-static">
                    <span class="ta-tl-icon" style="flex-direction: column; gap: 0; line-height: 1;">
                        <b style="font-size: 15px; font-weight: 600; color: var(--ui-text);">{{ $record->work_date->format('j') }}</b>
                        <small style="font-size: 9.5px; text-transform: uppercase; letter-spacing: .04em; color: var(--ui-muted);">{{ $record->work_date->format('D') }}</small>
                    </span>
                    <div class="ta-tl-main">
                        <div class="ta-tl-title">{{ $record->check_in_time?->format('g:i A') ?? '—' }} – {{ $record->check_out_time?->format('g:i A') ?? '—' }}</div>
                        <div class="ta-tl-sub">{{ $record->work_date->format('l, j M') }}</div>
                    </div>
                    <div class="ta-tl-side">
                        <span class="ta-tl-time" style="font-size: 14px; color: var(--ui-text); font-weight: 600;">{{ $record->total_hours !== null ? $record->total_hours . ' h' : '—' }}</span>
                        @if ($record->ot_hours > 0)
                            <span class="ta-tag is-ongoing">+{{ $record->ot_hours }} OT</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection

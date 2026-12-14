<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\IdleTimeCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/** Idle / Travel Time report: gaps between each technician's jobs on a chosen day. */
class IdleTimeController extends Controller
{
    use \App\Http\Controllers\Concerns\ExportsListing;

    public function index(Request $request)
    {
        $date = $request->filled('date') && strtotime($request->input('date'))
            ? Carbon::parse($request->input('date'))->startOfDay()
            : today();
        if ($date->isFuture()) {
            $date = today();
        }

        $rows = IdleTimeCalculator::forDay($date, IdleTimeCalculator::teamTechnicianIds(Auth::user()));

        if ($request->filled('technician')) {
            $needle = mb_strtolower($request->input('technician'));
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower(optional($r['technician'])->name . ' ' . optional($r['technician'])->employee_id), $needle))->values();
        }

        $totals = [
            'technicians' => $rows->where('on_leave', false)->count(),
            'worked'      => $rows->sum('worked_min'),
            'idle'        => $rows->sum('idle_min'),
            'on_leave'    => $rows->where('on_leave', true)->count(),
        ];

        if ($this->wantsExport($request)) {
            $hm = fn ($m) => sprintf('%d:%02d', intdiv((int) $m, 60), (int) $m % 60);
            return $this->exportListing($rows, 'Idle Travel Time ' . $date->format('Y-m-d'), [
                'Date'               => fn () => $date->format('d M Y'),
                'Employee ID'        => fn ($r) => optional($r['technician'])->employee_id,
                'Technician'         => fn ($r) => optional($r['technician'])->name,
                'On Leave'           => fn ($r) => $r['on_leave'] ? 'Yes' : 'No',
                'Jobs'               => fn ($r) => $r['jobs'],
                'First Start'        => fn ($r) => $r['first_start']?->format('h:i A'),
                'Last Finish'        => fn ($r) => $r['last_end']?->format('h:i A') ?? ($r['jobs'] ? 'Still working' : ''),
                'Worked (h:mm)'      => fn ($r) => $hm($r['worked_min']),
                'Idle / Travel (h:mm)' => fn ($r) => $hm($r['idle_min']),
                'Gaps'               => fn ($r) => collect($r['gaps'])->map(fn ($g) => $g['from']->format('h:i A') . '–' . $g['to']->format('h:i A') . ' (' . $g['minutes'] . 'm)')->implode(', '),
            ]);
        }

        return view('admin.idle-time.index', compact('rows', 'date', 'totals'));
    }
}

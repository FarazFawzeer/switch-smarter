<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobRecord;
use App\Models\Route as RouteModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MonthlyMaintenanceController extends Controller
{
    use \App\Http\Controllers\Concerns\ExportsListing;

    public function index(Request $request)
    {
        $month = (int) $request->get('month', now()->month);
        $year = (int) $request->get('year', now()->year);

        $query = JobRecord::query()
            ->where('job_type', 'ppm')
            ->whereNull('parent_job_id') // Rev 9: a joined technician's row is part of the same visit
            ->whereNotNull('elevator_unit_id') // orphan visits (unit deleted) are not real PPMs
            ->whereYear('scheduled_date', $year)
            ->whereMonth('scheduled_date', $month)
            ->with(['contract:id,project_name,location,route_id,assigned_engineer_id', 'contract.route:id,route_no', 'contract.engineer:id,name', 'unit:id,identification_no,unit_number', 'technician:id,name,employee_id,supervisor_id', 'technician.supervisor:id,engineer_id', 'helpers.technician:id,name']);

        if ($request->filled('engineer_id')) {
            $query->whereHas('contract', fn ($q) => $q->where('assigned_engineer_id', $request->input('engineer_id')));
        }

        if ($request->filled('technician_id')) {
            $query->involvingTechnician((int) $request->input('technician_id'));
        }

        if ($request->filled('route_id')) {
            $query->whereHas('contract', fn ($q) => $q->where('route_id', $request->input('route_id')));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('contract', fn ($cq) => $cq->where('project_name', 'like', "%{$search}%"))
                  ->orWhereHas('unit', fn ($uq) => $uq->where('identification_no', 'like', "%{$search}%"));
            });
        }

        // ---- column filters ----
        if ($request->filled('project')) {
            $project = $request->input('project');
            $query->whereHas('contract', fn ($c) => $c->where(fn ($w) => $w->where('project_name', 'like', "%{$project}%")->orWhere('location', 'like', "%{$project}%")));
        }
        if ($request->filled('unit')) {
            $unit = $request->input('unit');
            $query->whereHas('unit', fn ($u) => $u->where(fn ($w) => $w->where('identification_no', 'like', "%{$unit}%")->orWhere('unit_number', 'like', "%{$unit}%")));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('scheduled_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('scheduled_date', '<=', $request->input('date_to'));
        }

        // Summary counts computed on the FULL filtered set (before status filter/pagination),
        // via one aggregate query. Counted per UNIT, so a unit with two visits in a month
        // can never be counted twice.
        $summaryQuery = clone $query;
        $summary = $summaryQuery->selectRaw("
                COUNT(DISTINCT CASE WHEN status = 'completed' THEN elevator_unit_id END) as completed,
                COUNT(DISTINCT CASE WHEN status IN ('pending','overdue') AND scheduled_date < ? THEN elevator_unit_id END) as overdue,
                COUNT(DISTINCT CASE WHEN status = 'pending' AND scheduled_date >= ? THEN elevator_unit_id END) as pending,
                COUNT(DISTINCT CASE WHEN status IN ('in_progress','on_hold') THEN elevator_unit_id END) as in_progress,
                COUNT(DISTINCT elevator_unit_id) as scheduled
            ", [now()->toDateString(), now()->toDateString()])
            ->first();

        // Total PPMs comes from the MASTER LIST: every unit on an active contract that matches
        // the filters. With a technician selected, it's the units assigned to that technician.
        if ($request->filled('technician_id')) {
            $summary->total = (int) $summary->scheduled;
            $summary->not_scheduled = null;
        } else {
            $masterList = \App\Models\ElevatorUnit::query()
                ->join('contracts', 'contracts.id', '=', 'elevator_units.contract_id')
                ->where('contracts.status', 'active');

            if ($request->filled('engineer_id')) {
                $masterList->where('contracts.assigned_engineer_id', $request->input('engineer_id'));
            }
            if ($request->filled('route_id')) {
                $masterList->where('contracts.route_id', $request->input('route_id'));
            }
            if ($request->filled('search')) {
                $search = $request->input('search');
                $masterList->where(function ($q) use ($search) {
                    $q->where('contracts.project_name', 'like', "%{$search}%")
                        ->orWhere('elevator_units.identification_no', 'like', "%{$search}%");
                });
            }

            $summary->total = $masterList->count();
            $summary->not_scheduled = max(0, $summary->total - (int) $summary->scheduled);
        }

        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'overdue') {
                $query->whereIn('status', ['pending', 'overdue'])->whereDate('scheduled_date', '<', now()->toDateString());
            } elseif ($status === 'pending') {
                $query->where('status', 'pending')->whereDate('scheduled_date', '>=', now()->toDateString());
            } elseif ($status === 'in_progress') {
                $query->whereIn('status', ['in_progress', 'on_hold']); // same as the In Progress figure: saved work is still open
            } else {
                $query->where('status', $status);
            }
        }

        $dir = $request->get('dir') === 'desc' ? 'desc' : 'asc';
        match ($request->get('sort')) {
            'project' => $query->orderBy(\App\Models\Contract::select('project_name')->whereColumn('contracts.id', 'jobs_records.contract_id'), $dir),
            'unit'    => $query->orderBy(\App\Models\ElevatorUnit::select('identification_no')->whereColumn('elevator_units.id', 'jobs_records.elevator_unit_id'), $dir),
            default   => $query->orderBy('scheduled_date', $request->get('sort') === 'date' ? $dir : 'asc'),
        };
        if ($this->wantsExport($request)) {
            return $this->exportListing($query->orderBy('jobs_records.id'), 'Preventive Maintenance ' . sprintf('%04d-%02d', $year, $month), [
                'Scheduled Date' => 'scheduled_date',
                'Project'        => 'contract.project_name',
                'Location'       => 'contract.location',
                'Route'          => 'contract.route.route_no',
                'Unit ID'        => 'unit.identification_no',
                'Unit No'        => 'unit.unit_number',
                'Technician(s)'  => fn ($j) => $j->technicianLabel(),
                'Engineer'       => 'contract.engineer.name',
                'Status'         => fn ($j) => self::statusLabel($j),
                'Started'        => fn ($j) => $j->check_in_time?->format('d M Y h:i A'),
                'Finished'       => fn ($j) => $j->check_out_time?->format('d M Y h:i A'),
                'Remarks'        => 'description',
            ]);
        }

        $jobs = $query->orderBy('jobs_records.id')->paginate(30)->withQueryString();

        $engineers = User::where('type', 'Engineer')->select('id', 'name')->get();
        $technicians = User::where('type', 'Technician')->select('id', 'name', 'employee_id')->get();
        $routes = RouteModel::orderBy('route_no')->get();

        $monthOptions = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => Carbon::create()->month($m)->format('F')]);
        $yearOptions = range(now()->year - 2, now()->year + 2);

        $visitWarnings = \App\Services\ScheduleWarnings::forJobs($jobs->getCollection());

        return view('admin.monthly-maintenance.index', compact(
            'jobs', 'summary', 'engineers', 'technicians', 'routes',
            'month', 'year', 'monthOptions', 'yearOptions', 'visitWarnings'
        ));
    }

    /** Status as the PPM list shows it (a pending visit whose date has passed is overdue). */
    public static function statusLabel($job): string
    {
        if (in_array($job->status, ['pending', 'overdue'], true) && $job->scheduled_date && $job->scheduled_date->lt(today())) {
            return 'Overdue';
        }

        return ['pending' => 'Pending', 'in_progress' => 'In Progress', 'on_hold' => 'Saved', 'completed' => 'Completed'][$job->status]
            ?? ucfirst(str_replace('_', ' ', (string) $job->status));
    }
}

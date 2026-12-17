<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\ContractRenewal;
use App\Models\User;
use App\Imports\ElevatorUnitsImport;
use App\Imports\ContractsMasterListImport;
use App\Exports\ContractsMasterListTemplateExport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ContractController extends Controller implements HasMiddleware
{
    use \App\Http\Controllers\Concerns\ExportsListing;

    /** Rev 9: Engineers / Supervisors can only view the Master List. */
    public static function middleware(): array
    {
        return [new Middleware('role:' . implode(',', Contract::EDIT_ROLES), except: ['index', 'show'])];
    }

    public function index(Request $request)
    {
        $view = $request->get('view', 'list'); // 'grid' or 'list'

        if ($view === 'grid') {
            return $this->gridView($request);
        }

        return $this->listView($request);
    }

    /**
     * List view: one row per elevator unit, with full contract context attached.
     */
    private function listView(Request $request)
    {
        $visibleContractIds = Contract::visibleTo(Auth::user())->pluck('id');

        $query = \App\Models\ElevatorUnit::query()
            ->join('contracts', 'contracts.id', '=', 'elevator_units.contract_id')
            ->whereIn('elevator_units.contract_id', $visibleContractIds)
            ->select(
                'elevator_units.*',
                'contracts.project_name',
                'contracts.project_type',
                'contracts.location',
                'contracts.contract_number',
                'contracts.route_id',
                'contracts.assigned_engineer_id',
                'contracts.contract_start_date',
                'contracts.contract_end_date',
                'contracts.status as contract_status'
            )
            ->with(['contract.route:id,route_no', 'contract.engineer:id,name']);

        // Rev 9: Technician / Supervisor come from the ROUTE allocation (Team → technician's route,
        // Master List → project's route), not from whoever happened to do a job — so a technician
        // working the wrong unit can never move a project onto his name.
        $routeTechWhere = "ru.route_id = contracts.route_id AND u.type = 'Technician'
                AND (u.work_category IS NULL OR u.work_category = '' OR FIND_IN_SET('ppm', u.work_category))";
        $technicianNamesSql = "(SELECT GROUP_CONCAT(u.name ORDER BY u.name SEPARATOR ', ')
                FROM route_user ru JOIN users u ON u.id = ru.user_id WHERE {$routeTechWhere})";
        $supervisorNamesSql = "COALESCE(
                (SELECT name FROM users WHERE users.id = contracts.assigned_supervisor_id),
                (SELECT GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ')
                    FROM route_user ru JOIN users u ON u.id = ru.user_id JOIN users s ON s.id = u.supervisor_id WHERE {$routeTechWhere}))";

        $query->selectRaw("{$technicianNamesSql} AS technician_name")
            ->selectRaw("{$supervisorNamesSql} AS supervisor_name")
            ->selectRaw('(SELECT route_no FROM routes WHERE routes.id = contracts.route_id) AS route_no')
            ->selectRaw('(SELECT name FROM users WHERE users.id = contracts.assigned_engineer_id) AS engineer_name');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('contracts.project_name', 'like', "%{$search}%")
                    ->orWhere('contracts.location', 'like', "%{$search}%")
                    ->orWhere('contracts.contract_number', 'like', "%{$search}%")
                    ->orWhere('elevator_units.identification_no', 'like', "%{$search}%")
                    ->orWhere('elevator_units.unit_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('contracts.status', $request->input('status'));
        }

        if ($request->filled('project_type')) {
            $query->where('contracts.project_type', $request->input('project_type'));
        }

        if ($request->filled('engineer_id')) {
            $query->where('contracts.assigned_engineer_id', $request->input('engineer_id'));
        }

        if ($request->filled('route_id')) {
            $query->where('contracts.route_id', $request->input('route_id'));
        }

        if ($request->filled('unit_type')) {
            $query->where('elevator_units.unit_type', $request->input('unit_type'));
        }

        if ($request->filled('elevator_type')) {
            $query->where('elevator_units.elevator_type', $request->input('elevator_type'));
        }

        // ---- column-heading filters (text = "contains", dates = range) ----
        $textFilters = [
            'f_unit'     => ['elevator_units.identification_no'],
            'f_unit_no'  => ['elevator_units.unit_number'],
            'f_project'  => ['contracts.project_name'],
            'f_location' => ['contracts.location'],
            'f_contract' => ['contracts.contract_number'],
            'f_speed'    => ['elevator_units.speed'],
            'f_capacity' => ['elevator_units.capacity'],
            'f_brand'    => ['elevator_units.brand'],
            'f_model'    => ['elevator_units.model'],
        ];
        foreach ($textFilters as $param => $columns) {
            if ($request->filled($param)) {
                $term = trim($request->input($param));
                $query->where(fn ($q) => collect($columns)->each(fn ($col) => $q->orWhere($col, 'like', "%{$term}%")));
            }
        }

        // technician / supervisor are computed columns — filter on the same expressions
        if ($request->filled('f_technician')) {
            $query->whereRaw("{$technicianNamesSql} LIKE ?", ['%' . trim($request->input('f_technician')) . '%']);
        }
        if ($request->filled('f_supervisor')) {
            $query->whereRaw("{$supervisorNamesSql} LIKE ?", ['%' . trim($request->input('f_supervisor')) . '%']);
        }

        foreach (['start' => 'contracts.contract_start_date', 'end' => 'contracts.contract_end_date', 'created' => 'elevator_units.created_at'] as $prefix => $column) {
            if ($request->filled("{$prefix}_from")) {
                $query->whereDate($column, '>=', $request->input("{$prefix}_from"));
            }
            if ($request->filled("{$prefix}_to")) {
                $query->whereDate($column, '<=', $request->input("{$prefix}_to"));
            }
        }

        $sortable = [
            'project_name'         => 'contracts.project_name',
            'project_type'         => 'contracts.project_type',
            'location'             => 'contracts.location',
            'contract_number'      => 'contracts.contract_number',
            'contract_start_date'  => 'contracts.contract_start_date',
            'contract_end_date'    => 'contracts.contract_end_date',
            'contract_status'      => 'contracts.status',
            'identification_no'    => 'elevator_units.identification_no',
            'unit_number'          => 'elevator_units.unit_number',
            'unit_type'            => 'elevator_units.unit_type',
            'elevator_type'        => 'elevator_units.elevator_type',
            'speed'                => 'elevator_units.speed',
            'capacity'             => 'elevator_units.capacity',
            'brand'                => 'elevator_units.brand',
            'model'                => 'elevator_units.model',
            'created_at'           => 'elevator_units.created_at',
            'route_no'             => 'route_no',
            'engineer_name'        => 'engineer_name',
            'technician_name'      => 'technician_name',
            'supervisor_name'      => 'supervisor_name',
        ];

        $sort = $request->get('sort');
        $dir = $request->get('dir', 'asc') === 'desc' ? 'desc' : 'asc';

        if ($sort && array_key_exists($sort, $sortable)) {
            $query->orderBy($sortable[$sort], $dir)->orderBy('elevator_units.id', $dir);
        } else {
            $query->orderBy('contracts.project_name')->orderBy('elevator_units.identification_no');
        }

        if ($this->wantsExport($request)) {
            $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d M Y') : '';
            return $this->exportListing($query, 'Master List', [
                'Unit ID'         => 'identification_no',
                'Unit No'         => 'unit_number',
                'Project'         => 'project_name',
                'Project Type'    => 'project_type',
                'Location'        => 'location',
                'Contract No'     => 'contract_number',
                'Route'           => 'route_no',
                'Engineer'        => 'engineer_name',
                'Supervisor'      => 'supervisor_name',
                'Technician'      => 'technician_name',
                'Contract Start'  => fn ($u) => $d($u->contract_start_date),
                'Contract End'    => fn ($u) => $d($u->contract_end_date),
                'Contract Status' => fn ($u) => ucfirst((string) $u->contract_status),
                'Unit Type'       => 'unit_type',
                'Elevator Type'   => 'elevator_type',
                'Speed'           => 'speed',
                'Capacity'        => 'capacity',
                'Brand'           => 'brand',
                'Model'           => 'model',
                'Unit Status'     => fn ($u) => ucfirst((string) $u->operational_status),
                'Added On'        => fn ($u) => $d($u->created_at),
            ]);
        }

        $units = $query->paginate(25)->withQueryString();

        $engineers = User::where('type', 'Engineer')->select('id', 'name')->get();
        $routes = \App\Models\Route::orderBy('route_no')->get();
        $projectTypes = ['Residential', 'Commercial', 'Industrial', 'Hospital', 'Hotel', 'Mixed Use'];
        $unitTypes = \App\Models\ElevatorUnit::UNIT_TYPES;
        $elevatorTypes = ['Passenger', 'Service', 'Freight'];

        return view('admin.contracts.index', compact(
            'units',
            'engineers',
            'routes',
            'projectTypes',
            'unitTypes',
            'elevatorTypes',
            'sort',
            'dir'
        ))->with('view', 'list');
    }

    /**
     * Grid view: unchanged, still one card per contract.
     */
    private function gridView(Request $request)
    {
        $query = Contract::with(['engineer:id,name', 'route:id,route_no', 'elevatorUnits'])
            ->visibleTo(Auth::user());

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('project_name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('contract_number', 'like', "%{$search}%");
            });
        }

        // the summary cards count every matching project, not only the page on screen
        $statusCounts = (clone $query)->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        // a project's towers / buildings are separate rows: count the project once, by name
        $projectCount = (clone $query)->distinct()->count(\Illuminate\Support\Facades\DB::raw('TRIM(project_name)'));

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($this->wantsExport($request)) {
            return $this->exportListing($query->latest(), 'Projects', [
                'Project'      => 'project_name',
                'Project Type' => 'project_type',
                'Location'     => 'location',
                'Contract No'  => 'contract_number',
                'Route'        => 'route.route_no',
                'Engineer'     => 'engineer.name',
                'Units'        => fn ($c) => $c->elevatorUnits->count(),
                'Start'        => 'contract_start_date',
                'End'          => 'contract_end_date',
                'Status'       => fn ($c) => ucfirst((string) $c->status),
            ]);
        }

        $contracts = $query->latest()->paginate(9)->withQueryString();

        return view('admin.contracts.index', compact('contracts', 'statusCounts', 'projectCount'))->with('view', 'grid');
    }

    public function show(Contract $contract)
    {
        $contract->load(['engineer', 'route', 'elevatorUnits', 'creator', 'renewals.renewedBy']);

        return view('admin.contracts.show', compact('contract'));
    }

    public function create()
    {
        $engineers = User::where('type', 'Engineer')->select('id', 'name')->get();
        $routes = \App\Models\Route::with(['users' => fn($q) => $q->where('type', 'Engineer')])
            ->orderBy('route_no')
            ->get();

        return view('admin.contracts.create', compact('engineers', 'routes'));
    }


    public function store(Request $request)
    {
        $validator = $this->validateContract($request);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        $newRouteNo = trim($request->input('new_route_no', ''));
        if ($newRouteNo !== '') {
            $route = \App\Models\Route::firstOrCreate(['route_no' => $newRouteNo]);
            $data['route_id'] = $route->id;
        }
        unset($data['new_route_no']);
        $elevators = $data['elevators'] ?? [];
        unset($data['elevators']);

        $data = $this->applyProjectTypeOverride($request, $data);
        $data['custom_fields'] = $this->buildCustomFields(
            $request->input('custom_field_labels', []),
            $request->input('custom_field_values', [])
        );

        $data['status'] = 'active';
        $data['created_by'] = Auth::id();

        if ($request->hasFile('contract_document')) {
            $file = $request->file('contract_document');
            $filename = time() . '_' . Str::slug($data['project_name']) . '.' . $file->getClientOriginalExtension();
            $data['contract_document'] = \App\Support\ImageOptimizer::store($file, 'contracts', $filename, \App\Support\ImageOptimizer::DOCUMENT);   // resized + metadata stripped (images only)
        }

        $contract = DB::transaction(function () use ($data, $elevators) {
            $data['contract_number'] = $this->generateContractNumber();

            $contract = Contract::create($data);

            foreach ($elevators as $index => $elevator) {
                $elevator['custom_fields'] = $this->buildCustomFields(
                    $elevator['custom_field_labels'] ?? [],
                    $elevator['custom_field_values'] ?? []
                );
                unset($elevator['custom_field_labels'], $elevator['custom_field_values']);

                $contract->elevatorUnits()->create($elevator);
            }

            return $contract;
        });

        \App\Services\SystemNotifier::projectAdded($contract);

        return response()->json([
            'success'  => true,
            'message'  => 'Project saved.',
            'contract' => $contract,
            'redirect' => route('admin.contracts.show', $contract->id),
        ]);
    }

    public function edit(Contract $contract)
    {
        $contract->load('elevatorUnits');
        $engineers = User::where('type', 'Engineer')->select('id', 'name')->get();
        $routes = \App\Models\Route::with(['users' => fn($q) => $q->where('type', 'Engineer')])
            ->orderBy('route_no')
            ->get();

        return view('admin.contracts.edit', compact('contract', 'engineers', 'routes'));
    }

    public function update(Request $request, Contract $contract)
    {
        $validator = $this->validateContract($request);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        $newRouteNo = trim($request->input('new_route_no', ''));
        if ($newRouteNo !== '') {
            $route = \App\Models\Route::firstOrCreate(['route_no' => $newRouteNo]);
            $data['route_id'] = $route->id;
        }
        unset($data['new_route_no']);
        $elevators = $data['elevators'] ?? [];
        unset($data['elevators']);

        $data = $this->applyProjectTypeOverride($request, $data);
        $data['custom_fields'] = $this->buildCustomFields(
            $request->input('custom_field_labels', []),
            $request->input('custom_field_values', [])
        );

        $data['status'] = $request->input('status', $contract->status);

        if ($request->hasFile('contract_document')) {
            if ($contract->contract_document) {
                Storage::disk('public')->delete($contract->contract_document);
            }
            $file = $request->file('contract_document');
            $filename = time() . '_' . Str::slug($data['project_name']) . '.' . $file->getClientOriginalExtension();
            $data['contract_document'] = \App\Support\ImageOptimizer::store($file, 'contracts', $filename, \App\Support\ImageOptimizer::DOCUMENT);   // resized + metadata stripped (images only)
        }

        // Units are updated IN PLACE (matched by id, then by identification no) — never
        // deleted and re-created, because that orphaned every PPM visit already scheduled
        // for them and caused duplicate visits / wrong unit counts.
        $existingUnits = $contract->elevatorUnits()->get();
        $plan = $this->planUnitSync($existingUnits, $elevators);

        if (! empty($elevators) && $plan['removed']->isNotEmpty()) {
            $blockedIds = $this->unitIdsWithWorkHistory($plan['removed']->pluck('id')->all());
            if ($blockedIds->isNotEmpty()) {
                $blockedNames = $plan['removed']->whereIn('id', $blockedIds->all())->pluck('identification_no');

                return response()->json([
                    'success' => false,
                    'errors'  => ['elevators' => [
                        'These units already have maintenance work recorded and cannot be removed: '
                        . $blockedNames->implode(', ') . '. Keep the same number of units, or remove other units instead.',
                    ]],
                ], 422);
            }
        }

        DB::transaction(function () use ($contract, $data, $elevators, $plan) {
            $contract->update($data);

            if (empty($elevators)) {
                return;
            }

            foreach ($plan['rows'] as [$unit, $elevator]) {
                $elevator['custom_fields'] = $this->buildCustomFields(
                    $elevator['custom_field_labels'] ?? [],
                    $elevator['custom_field_values'] ?? []
                );
                unset($elevator['custom_field_labels'], $elevator['custom_field_values'], $elevator['id']);

                if ($unit) {
                    $unit->update($elevator);
                } else {
                    $contract->elevatorUnits()->create($elevator);
                }
            }

            if ($plan['removed']->isNotEmpty()) {
                $this->deleteUnitsAndPendingVisits($plan['removed']->pluck('id')->all());
            }
        });

        return response()->json([
            'success'  => true,
            'message'  => 'Project updated.',
            'redirect' => route('admin.contracts.show', $contract->id),
        ]);
    }

    public function destroy(Request $request, Contract $contract)
    {
        if ($this->contractHasWorkHistory($contract->id)) {
            $isSuperAdmin = Auth::user()->type === 'Super Admin';

            // Super Admin may force it, after typing the project name exactly to confirm
            $confirmed = $isSuperAdmin && $request->boolean('force')
                && trim((string) $request->input('confirm_name')) === trim($contract->project_name);

            if (! $confirmed) {
                return response()->json([
                    'success'   => false,
                    'can_force' => $isSuperAdmin,
                    'project'   => $contract->project_name,
                    'message'   => $isSuperAdmin
                        ? 'This project has maintenance work recorded. Deleting it also removes all its units, jobs, timesheet entries and history.'
                        : 'This project already has maintenance work recorded, so it cannot be deleted. Mark it as Cancelled or Expired instead, or ask a Super Admin.',
                ], 422);
            }
        }

        $this->deleteContract($contract);

        return response()->json([
            'success' => true,
            'message' => 'Project deleted.'
        ]);
    }

    /**
     * Master list bulk delete — removes the selected UNITS, or the whole PROJECTS
     * those units belong to. Anything with recorded maintenance work is skipped.
     */
    public function bulkDestroy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mode'       => ['required', Rule::in(['units', 'projects'])],
            'unit_ids'   => ['required', 'array', 'min:1'],
            'unit_ids.*' => ['integer'],
        ], [
            'unit_ids.required' => 'Select at least one row first.',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $visibleContractIds = Contract::visibleTo(Auth::user())->pluck('id');
        $units = \App\Models\ElevatorUnit::whereIn('id', $request->input('unit_ids'))
            ->whereIn('contract_id', $visibleContractIds)
            ->get(['id', 'contract_id', 'identification_no']);

        $deleted = 0;
        $skipped = [];

        if ($request->input('mode') === 'projects') {
            $contracts = Contract::whereIn('id', $units->pluck('contract_id')->unique())->get();

            foreach ($contracts as $contract) {
                if ($this->contractHasWorkHistory($contract->id)) {
                    $skipped[] = $contract->project_name . ' (has maintenance work recorded)';
                    continue;
                }
                $this->deleteContract($contract);
                $deleted++;
            }

            $message = "{$deleted} project(s) deleted.";
        } else {
            $blockedIds = $this->unitIdsWithWorkHistory($units->pluck('id')->all());
            $deletable = $units->reject(fn ($u) => $blockedIds->contains((int) $u->id));

            foreach ($units->whereIn('id', $blockedIds->all()) as $unit) {
                $skipped[] = $unit->identification_no . ' (has maintenance work recorded)';
            }

            $emptiedProjects = [];
            DB::transaction(function () use ($deletable, &$emptiedProjects) {
                $this->deleteUnitsAndPendingVisits($deletable->pluck('id')->all());

                // keep each project's unit count in line with what's left; a project left with
                // NO units and no jobs is removed too — otherwise it stays invisible in the
                // master list (one row per unit) while still holding its route
                foreach ($deletable->pluck('contract_id')->unique() as $contractId) {
                    $remaining = \App\Models\ElevatorUnit::where('contract_id', $contractId)->count();
                    $contract = Contract::find($contractId);

                    if ($remaining === 0 && ! $contract->jobs()->exists()) {
                        $this->deleteContract($contract);
                        $emptiedProjects[] = $contract->project_name;
                    } else {
                        $contract->update(['number_of_elevators' => $remaining]);
                    }
                }
            });

            $deleted = $deletable->count();
            $message = "{$deleted} unit(s) deleted.";
            if ($emptiedProjects) {
                $message .= ' ' . count($emptiedProjects) . ' project(s) left with no units were removed too.';
            }
        }

        if ($skipped) {
            $message .= ' ' . count($skipped) . ' skipped.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'skipped' => $skipped,
        ]);
    }

    /**
     * Pairs each submitted unit row with the existing unit it updates (by id, falling back
     * to identification no), and lists existing units no longer present in the form.
     */
    private function planUnitSync($existingUnits, array $elevators): array
    {
        $byId = $existingUnits->keyBy('id');
        $usedIds = [];
        $rows = [];

        foreach ($elevators as $elevator) {
            $unit = null;
            $id = isset($elevator['id']) ? (int) $elevator['id'] : 0;

            if ($id && $byId->has($id) && ! in_array($id, $usedIds, true)) {
                $unit = $byId->get($id);
            } else {
                $unit = $existingUnits->first(fn ($u) => ! in_array($u->id, $usedIds, true)
                    && strcasecmp($u->identification_no, trim($elevator['identification_no'] ?? '')) === 0);
            }

            if ($unit) {
                $usedIds[] = $unit->id;
            }

            $rows[] = [$unit, $elevator];
        }

        return [
            'rows'    => $rows,
            'removed' => $existingUnits->reject(fn ($u) => in_array($u->id, $usedIds, true))->values(),
        ];
    }

    /** IDs of the given units that have any started/completed job. */
    private function unitIdsWithWorkHistory(array $unitIds)
    {
        if (empty($unitIds)) {
            return collect();
        }

        return \App\Models\JobRecord::whereIn('elevator_unit_id', $unitIds)
            ->where(fn ($q) => $q->whereNotNull('check_in_time')->orWhereIn('status', ['in_progress', 'on_hold', 'completed']))
            ->distinct()
            ->pluck('elevator_unit_id')
            ->map(fn ($id) => (int) $id);
    }

    private function contractHasWorkHistory(int $contractId): bool
    {
        return \App\Models\JobRecord::where('contract_id', $contractId)
            ->where(fn ($q) => $q->whereNotNull('check_in_time')->orWhereIn('status', ['in_progress', 'on_hold', 'completed']))
            ->exists();
    }

    /** Deletes units together with their not-yet-started jobs, so no orphan visits are left behind. */
    private function deleteUnitsAndPendingVisits(array $unitIds): void
    {
        if (empty($unitIds)) {
            return;
        }

        \App\Models\JobRecord::whereIn('elevator_unit_id', $unitIds)
            ->whereNull('check_in_time')
            ->whereNotIn('status', ['in_progress', 'on_hold', 'completed'])
            ->delete();

        \App\Models\ElevatorUnit::whereIn('id', $unitIds)->delete();
    }

    private function deleteContract(Contract $contract): void
    {
        if ($contract->contract_document) {
            Storage::disk('public')->delete($contract->contract_document);
        }

        // units and jobs cascade at database level
        $contract->delete();
    }

    public function importElevatorUnits(Request $request, Contract $contract)
    {
        $validator = Validator::make($request->all(), [
            'units_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        try {
            Excel::import(new ElevatorUnitsImport($contract->id), $request->file('units_file'));
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors'  => ['units_file' => ['One or more rows are missing an identification number. Please check the file and try again.']]
            ], 422);
        }

        return response()->json([
            'success'  => true,
            'message'  => 'Elevator units imported.',
            'redirect' => route('admin.contracts.show', $contract->id),
        ]);
    }

    /**
     * Download the blank Excel template for the master-list bulk upload.
     */
    public function downloadMasterListTemplate()
    {
        return Excel::download(new ContractsMasterListTemplateExport(), 'contracts-master-list-template.xlsx');
    }

    /**
     * Bulk-upload the master list: creates NEW contracts + elevator units only.
     * Does not update or edit any existing contract/unit.
     */
    public function importMasterList(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'master_list_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $import = new ContractsMasterListImport();

        try {
            Excel::import($import, $request->file('master_list_file'));
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'errors'  => ['master_list_file' => ['Could not read the file: ' . $e->getMessage()]]
            ], 422);
        }

        if (empty($import->createdContracts) && ! empty($import->errors)) {
            return response()->json([
                'success' => false,
                'errors'  => ['master_list_file' => $import->errors]
            ], 422);
        }

        foreach ($import->newContracts as $newContract) {
            \App\Services\SystemNotifier::projectAdded($newContract);
        }

        $message = count($import->createdContracts) . ' project(s) imported (new projects created, or units added to existing ones)';
        if (count($import->errors)) {
            $message .= ', ' . count($import->errors) . ' row(s) skipped (see details).';
        } else {
            $message .= '.';
        }

        return response()->json([
            'success'    => true,
            'message'    => $message,
            'created'    => $import->createdContracts,
            'row_errors' => $import->errors,
            'redirect'   => route('admin.contracts.index'),
        ]);
    }

    public function renewForm(Contract $contract)
    {
        abort_unless($contract->status === 'expired' || $contract->contract_end_date->isPast(), 403);

        return view('admin.contracts.renew', compact('contract'));
    }

    public function renew(Request $request, Contract $contract)
    {
        $validator = Validator::make($request->all(), [
            'contract_start_date' => ['required', 'date'],
            'contract_end_date'   => ['required', 'date', 'after:contract_start_date'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        DB::transaction(function () use ($contract, $request) {
            ContractRenewal::create([
                'contract_id'          => $contract->id,
                'previous_start_date'  => $contract->contract_start_date,
                'previous_end_date'    => $contract->contract_end_date,
                'new_start_date'       => $request->input('contract_start_date'),
                'new_end_date'         => $request->input('contract_end_date'),
                'renewed_by'           => Auth::id(),
            ]);

            $contract->update([
                'contract_start_date' => $request->input('contract_start_date'),
                'contract_end_date'   => $request->input('contract_end_date'),
                'status'              => 'active',
                'is_scheduled'        => false,
                'ppm_start_date'      => null,
            ]);
        });

        return response()->json([
            'success'  => true,
            'message'  => 'Contract renewed. You can now schedule PPM for the new term.',
            'redirect' => route('admin.contracts.show', $contract->id),
        ]);
    }

    private function buildCustomFields(array $labels, array $values): array
    {
        $fields = [];
        foreach ($labels as $i => $label) {
            $label = trim($label);
            $value = trim($values[$i] ?? '');
            if ($label !== '') {
                $fields[] = ['label' => $label, 'value' => $value];
            }
        }
        return $fields;
    }

    private function applyProjectTypeOverride(Request $request, array $data): array
    {
        if (($data['project_type'] ?? null) === 'Other') {
            $data['project_type'] = trim($request->input('project_type_other', '')) ?: 'Other';
        }
        return $data;
    }

    private function generateContractNumber(): string
    {
        $last = Contract::lockForUpdate()->orderByDesc('id')->first();

        $nextNumber = 1;

        if ($last && $last->contract_number && preg_match('/(\d+)$/', $last->contract_number, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        } elseif ($last) {
            $nextNumber = $last->id + 1;
        }

        return str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function validateContract(Request $request)
    {
        return Validator::make($request->all(), [
            'project_name'         => ['required', 'string', 'max:255'],
            'route_id'             => ['nullable', 'required_without:new_route_no', 'exists:routes,id'],
            'new_route_no'         => ['nullable', 'string', 'max:50', 'unique:routes,route_no'],
            'project_type'         => ['nullable', 'string', 'max:100'],
            'location'             => ['required', 'string', 'max:255'],
            'number_of_elevators'  => ['required', 'integer', 'min:1', 'max:200'],
            'contract_start_date'  => ['required', 'date'],
            'contract_end_date'    => ['required', 'date', 'after:contract_start_date'],
            'route_no'             => ['nullable', 'string', 'max:100'],
            'assigned_engineer_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn($q) => $q->where('type', 'Engineer')),
            ],
            'contract_document'    => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'status'               => ['sometimes', 'string', Rule::in(['active', 'expired', 'cancelled'])],

            'elevators'                          => ['nullable', 'array'],
            'elevators.*.id'                     => ['nullable', 'integer'],
            'elevators.*.identification_no'      => ['required_with:elevators', 'string', 'max:100'],
            'elevators.*.unit_number'            => ['nullable', 'string', 'max:50'],
            'elevators.*.speed'                  => ['nullable', 'string', 'max:50'],
            'elevators.*.capacity'               => ['nullable', 'string', 'max:50'],
            'elevators.*.unit_type'              => ['nullable', Rule::in(\App\Models\ElevatorUnit::UNIT_TYPES)],
            'elevators.*.elevator_type'          => ['nullable', Rule::in(['Passenger', 'Service', 'Freight'])],
            'elevators.*.brand'                  => ['nullable', 'string', 'max:100'],
            'elevators.*.model'                  => ['nullable', 'string', 'max:100'],
            'elevators.*.custom_field_labels'    => ['nullable', 'array'],
            'elevators.*.custom_field_labels.*'  => ['nullable', 'string', 'max:255'],
            'elevators.*.custom_field_values'    => ['nullable', 'array'],
            'elevators.*.custom_field_values.*'  => ['nullable', 'string', 'max:255'],
        ], [
            'contract_end_date.after'                      => 'Contract end date must be after the start date.',
            'route_id.required_without'                    => 'Select the project route (or type a new route). PPM is planned and done by route.',
            'elevators.*.identification_no.required_with'  => 'Each unit needs an identification number.',
            'number_of_elevators.max'                       => 'For contracts with more than 200 units, please contact support.',
        ]);
    }
}
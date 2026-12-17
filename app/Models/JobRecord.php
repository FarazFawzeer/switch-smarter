<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class JobRecord extends Model
{
    protected $table = 'jobs_records';

    /** Work that is not finished yet, whatever its date. */
    public const OPEN_STATUSES = ['pending', 'overdue', 'in_progress', 'on_hold'];

    protected $fillable = [
        'site_id',
        'contract_id',
        'elevator_unit_id',
        'job_type',
        'job_code',
        'schedule_batch',
        'scheduled_date',
        'assigned_technician_id',
        'assigned_by',
        'reported_by',
        'status',
        'priority',
        'description',
        'breakdown_cause',
        'immediate_action_taken',
        'warranty_contract',
        'customer_name',
        'completed_at',
        'check_in_time',
        'check_in_lat',
        'check_in_lng',
        'check_out_time',
        'check_out_lat',
        'check_out_lng',
        'completion_photo',
        'completion_photos',
        'signature_path',
        'work_notes',
        'parts_used',
        'cost',
        'repair_job_no',
        'quotation_date',
        'po_status',
        'po_received_date',
        'po_number',
        'quotation_value',
        'scope_of_work',
        'quotation_attachment',
        'material_status',
        'site_status',
        'start_photo',
        'parent_job_id',
        'unit_status_after',
        'shutdown_reason',
        'times_adjusted_at',
        
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'completed_at'   => 'datetime',
        'check_in_time'  => 'datetime',
        'check_out_time' => 'datetime',
        'parts_used'     => 'array',
        'completion_photos' => 'array',
        'quotation_date'   => 'date',
        'po_received_date' => 'date',
        'times_adjusted_at' => 'datetime',
    ];

    /** Every completion photo: the first (completion_photo) then any extra ones. */
    public function completionPhotoList(): array
    {
        return array_values(array_filter(array_merge([$this->completion_photo], (array) ($this->completion_photos ?? []))));
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ElevatorUnit::class, 'elevator_unit_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function reschedules(): HasMany
    {
        return $this->hasMany(JobReschedule::class, 'job_record_id')->latest('id');
    }

    /**
     * Excludes PPM visits whose elevator unit no longer exists (unit_id was nulled
     * when the unit was deleted). They belong to no unit and only inflate counts.
     */
    public function scopeWithoutOrphanPpm(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('job_type', '!=', 'ppm')->orWhereNotNull('elevator_unit_id');
        });
    }

    public function hasStarted(): bool
    {
        return $this->check_in_time !== null || in_array($this->status, ['in_progress', 'on_hold', 'completed'], true);
    }

    /**
     * Splits this job's worked time into normal and overtime hours, using the
     * technician's shift end as the cut-off. Work started on a holiday (weekly day
     * off or listed public holiday) counts entirely as HOT instead.
     * Returns null while the job is still open.
     *
     * @return array{total: float, normal: float, ot: float, hot: float, holiday: ?string}|null
     */
    public function workedHours(?Shift $shift): ?array
    {
        if (! $this->check_in_time || ! $this->check_out_time) {
            return null;
        }

        $start = $this->check_in_time;
        $end = $this->check_out_time;
        $totalMinutes = max(0, $start->diffInMinutes($end));

        $holiday = Holiday::reasonFor($start);
        if ($holiday) {
            return [
                'total'   => round($totalMinutes / 60, 2),
                'normal'  => 0.0,
                'ot'      => 0.0,
                'hot'     => round($totalMinutes / 60, 2),
                'holiday' => $holiday,
            ];
        }

        $otMinutes = 0;
        if ($shift) {
            $shiftEnd = $shift->endFor($start);
            if ($end->gt($shiftEnd)) {
                $otMinutes = $shiftEnd->gt($start) ? $shiftEnd->diffInMinutes($end) : $totalMinutes;
            }
        }

        return [
            'total'   => round($totalMinutes / 60, 2),
            'normal'  => round(($totalMinutes - $otMinutes) / 60, 2),
            'ot'      => round($otMinutes / 60, 2),
            'hot'     => 0.0,
            'holiday' => null,
        ];
    }

    /**
     * Next job number for the type and year, e.g. BD-2026-00007. Based on the highest
     * number already issued (not a row count), so deleted jobs or helper rows can never
     * cause a repeat — job_code is unique in the database.
     */
    public static function generateJobCode(string $type): string
    {
        $prefixMap = ['ppm' => 'PPM', 'repair' => 'RP', 'breakdown' => 'BD', 'casual_job' => 'CJ'];
        $prefix = $prefixMap[$type] ?? 'JB';
        $year = now()->year;
        $stem = "{$prefix}-{$year}-";

        $last = static::where('job_code', 'like', $stem . '%')
            ->orderByRaw('CAST(SUBSTRING(job_code, ?) AS UNSIGNED) DESC', [strlen($stem) + 1])
            ->value('job_code');

        $next = $last ? ((int) substr($last, strlen($stem))) + 1 : 1;

        return sprintf('%s%05d', $stem, $next);
    }

    // ================= Team jobs =================

    /** The main job this row helps on (null = this IS the main job). */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_job_id');
    }

    /** Extra technicians' rows on this job — each has its own times / timesheet. */
    public function helpers(): HasMany
    {
        return $this->hasMany(self::class, 'parent_job_id');
    }

    /** Only main jobs — use for counting, so a job attended by 3 technicians counts once. */
    /*
     | Rev 9 — PPM by route. A planned PPM visit belongs to the contract's ROUTE (no technician)
     | until a route technician starts it; a second technician joins it (helper row, own times).
     */

    /** Planned by the office (scheduling) — not a PPM a technician started on his own. */
    public function scopePlanned(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNotNull('schedule_batch')
                ->orWhereNull('assigned_by')
                ->orWhereNotExists(fn ($u) => $u->selectRaw('1')->from('users')
                    ->whereColumn('users.id', 'jobs_records.assigned_by')->where('users.type', 'Technician'));
        });
    }

    /** What a technician sees: his own jobs + the open PPM visits of his route(s). */
    public function scopeVisibleToTechnician(Builder $query, User $technician): Builder
    {
        $routeIds = $technician->doesWork('ppm') ? $technician->routes()->pluck('routes.id')->all() : [];

        return $query->where(function ($w) use ($technician, $routeIds) {
            $w->where('assigned_technician_id', $technician->id);
            if ($routeIds) {
                $w->orWhere(fn ($p) => $p->whereNull('assigned_technician_id')->whereNull('parent_job_id')
                    ->where('job_type', 'ppm')
                    ->whereHas('contract', fn ($c) => $c->whereIn('route_id', $routeIds)));
                // a teammate already started my route's visit → it stays visible so I can JOIN it
                $w->orWhere(fn ($t) => $t->whereNull('parent_job_id')->where('job_type', 'ppm')
                    ->whereNotNull('assigned_technician_id')->where('assigned_technician_id', '!=', $technician->id)
                    ->whereNotNull('check_in_time')->whereIn('status', ['in_progress', 'on_hold'])
                    ->whereHas('contract', fn ($c) => $c->whereIn('route_id', $routeIds))
                    ->whereDoesntHave('helpers', fn ($h) => $h->where('assigned_technician_id', $technician->id)));
            }
        });
    }

    /** Office filter "technician X": his jobs, jobs he helped on, and his route's unclaimed PPM visits. */
    public function scopeInvolvingTechnician(Builder $query, int $technicianId): Builder
    {
        $routeIds = \Illuminate\Support\Facades\DB::table('route_user')->where('user_id', $technicianId)->pluck('route_id')->all();

        return $query->where(function ($w) use ($technicianId, $routeIds) {
            $w->where('assigned_technician_id', $technicianId)
                ->orWhereHas('helpers', fn ($h) => $h->where('assigned_technician_id', $technicianId));
            if ($routeIds) {
                $w->orWhere(fn ($p) => $p->whereNull('assigned_technician_id')->where('job_type', 'ppm')
                    ->whereHas('contract', fn ($c) => $c->whereIn('route_id', $routeIds)));
            }
        });
    }

    /** An unclaimed PPM visit waiting in its route's pool. */
    public function isRoutePool(): bool
    {
        return $this->job_type === 'ppm' && ! $this->assigned_technician_id && ! $this->parent_job_id;
    }

    /** A teammate's PPM visit this technician can join (it is not his own row). */
    public function isJoinableBy(?int $technicianId): bool
    {
        return $this->job_type === 'ppm' && ! $this->parent_job_id && $this->assigned_technician_id
            && (int) $this->assigned_technician_id !== (int) $technicianId;
    }

    /** Is this job's project on one of the technician's routes? */
    public function onRouteOf(User $technician): bool
    {
        $routeId = optional($this->contract)->route_id;

        return $routeId && $technician->routes()->where('routes.id', $routeId)->exists();
    }

    /** "Kavinda Silva", "Kavinda Silva + Ashan" or "R04 team" for an unclaimed visit. */
    public function technicianLabel(): string
    {
        if ($this->isRoutePool()) {
            $route = optional(optional($this->contract)->route)->route_no;

            return $route ? $route . ' team' : 'Route team';
        }
        $names = collect([optional($this->technician)->name]);
        if ($this->relationLoaded('helpers')) {
            $names = $names->concat($this->helpers->map(fn ($h) => optional($h->technician)->name));
        }

        return $names->filter()->unique()->implode(' + ') ?: '—';
    }

    public function scopePrimary(Builder $query): Builder
    {
        return $query->whereNull('parent_job_id');
    }

    /** Job number to show: helpers carry their main job's number. */
    public function displayCode(): ?string
    {
        return $this->job_code ?? optional($this->parent)->job_code;
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(TimesheetAdjustment::class, 'job_record_id')->latest('id');
    }
}

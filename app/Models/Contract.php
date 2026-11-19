<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class Contract extends Model
{
    /** Rev 9: only these roles add / edit / delete projects and units. Engineers & Supervisors view only. */
    public const EDIT_ROLES = ['Super Admin', 'Admin', 'Manager'];

    /** Units with a PPM visit PLANNED by the office (not a PPM a technician started on his own). */
    public const PLANNED_UNITS_SQL = "(SELECT COUNT(DISTINCT j.elevator_unit_id) FROM jobs_records j
        WHERE j.contract_id = contracts.id AND j.job_type = 'ppm' AND j.elevator_unit_id IS NOT NULL AND j.parent_job_id IS NULL
          AND (j.schedule_batch IS NOT NULL OR j.assigned_by IS NULL
               OR NOT EXISTS (SELECT 1 FROM users ab WHERE ab.id = j.assigned_by AND ab.type = 'Technician')))";

    /** Rev 9: active projects with units that still need a PPM schedule ("action bar" alert). */
    public function scopeNeedsPpmSchedule(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->whereRaw('(SELECT COUNT(*) FROM elevator_units u WHERE u.contract_id = contracts.id) > ' . self::PLANNED_UNITS_SQL);
    }

    public static function canEdit(?User $user): bool
    {
        return $user && in_array($user->type, self::EDIT_ROLES, true);
    }

    protected $fillable = [
        'project_name',
        'project_type',
        'location',
        'contract_number',
        'number_of_elevators',
        'contract_start_date',
        'contract_end_date',
        'ppm_start_date',
        'is_scheduled',
        'route_id',
        'assigned_engineer_id',
        'assigned_supervisor_id',
        'assigned_technician_id',
        'status',
        'contract_document',
        'custom_fields',
        'created_by',
    ];


    protected $casts = [
        'contract_start_date' => 'date',
        'contract_end_date'   => 'date',
        'ppm_start_date'      => 'date',
        'is_scheduled'        => 'boolean',
        'custom_fields'       => 'array',
    ];

    public function renewals(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ContractRenewal::class)->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function engineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_engineer_id');
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function elevatorUnits(): HasMany
    {
        return $this->hasMany(ElevatorUnit::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(JobRecord::class);
    }

    public function ppmJobs(): HasMany
    {
        return $this->hasMany(JobRecord::class)->where('job_type', 'ppm')->orderBy('scheduled_date');
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->contract_end_date->isFuture();
    }

    public function progressPercent(): int
    {
        $start = $this->contract_start_date;
        $end = $this->contract_end_date;
        $today = Carbon::today();

        if ($today->lte($start)) return 0;
        if ($today->gte($end)) return 100;

        $totalDays = $start->diffInDays($end);
        $elapsedDays = $start->diffInDays($today);

        return $totalDays > 0 ? (int) round(($elapsedDays / $totalDays) * 100) : 100;
    }

    public function daysRemaining(): int
    {
        return max(0, Carbon::today()->diffInDays($this->contract_end_date, false));
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->type) {
            'Engineer'   => $query->where('assigned_engineer_id', $user->id),
            'Supervisor' => $query->where(fn ($q) => $q->where('assigned_supervisor_id', $user->id)
                ->orWhereIn('route_id', fn ($r) => $r->select('route_id')->from('route_user')->where('user_id', $user->id))
                ->orWhereIn('route_id', fn ($r) => $r->select('ru.route_id')->from('route_user as ru')
                    ->join('users as t', 't.id', '=', 'ru.user_id')->where('t.supervisor_id', $user->id))),
            default      => $query,
        };
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_supervisor_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    public function route(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    /**
     * The PPM job scheduled for the current calendar month, if any.
     * Used by the Scheduling list to show this month's status at a glance.
     */
    public function currentMonthPpmJob(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(JobRecord::class)
            ->where('job_type', 'ppm')
            ->whereYear('scheduled_date', now()->year)
            ->whereMonth('scheduled_date', now()->month)
            ->latestOfMany('scheduled_date');
    }

    public function scheduledUnitsCount(): int
    {
        return $this->ppmJobs()
            ->whereNotNull('elevator_unit_id')
            ->distinct('elevator_unit_id')
            ->count('elevator_unit_id');
    }
}

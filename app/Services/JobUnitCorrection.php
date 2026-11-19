<?php

namespace App\Services;

use App\Models\ElevatorUnit;
use App\Models\JobRecord;
use App\Models\TimesheetAdjustment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Rev 9: the technician picked the wrong unit (e.g. ITC instead of his own route's unit).
 * The office moves the work to the correct unit:
 *  - the job (and anyone who joined it) moves to the correct unit / project;
 *  - a PPM visit the office had planned for the wrong unit is put back, so that unit is not left without its visit;
 *  - the correct unit's planned visit for that month (not started yet) is replaced by this work, so it is not done twice;
 *  - the change is kept in the job's adjustment history.
 */
class JobUnitCorrection
{
    public static function move(JobRecord $job, ElevatorUnit $target, User $by, string $reason): JobRecord
    {
        $job = $job->parent_job_id ? JobRecord::findOrFail($job->parent_job_id) : $job;
        $source = $job->unit;

        if ((int) $job->elevator_unit_id === (int) $target->id) {
            throw new RuntimeException('The job is already on this unit.');
        }

        $monthStart = $job->scheduled_date->copy()->startOfMonth()->toDateString();
        $monthEnd = $job->scheduled_date->copy()->endOfMonth()->toDateString();

        return DB::transaction(function () use ($job, $source, $target, $by, $reason, $monthStart, $monthEnd) {
            $wasPlanned = $job->job_type === 'ppm' && JobRecord::whereKey($job->id)->planned()->exists();

            $targetVisit = null;
            if ($job->job_type === 'ppm') {
                $targetVisits = JobRecord::primary()->where('elevator_unit_id', $target->id)->where('job_type', 'ppm')
                    ->whereBetween('scheduled_date', [$monthStart, $monthEnd])->lockForUpdate()->get();

                $busy = $targetVisits->first(fn ($v) => $v->check_in_time || in_array($v->status, ['in_progress', 'on_hold', 'completed'], true));
                if ($busy) {
                    throw new RuntimeException('Unit ' . $target->identification_no . ' already has a PPM visit ' . str_replace('_', ' ', $busy->status) . ' this month — it cannot take a second one.');
                }
                $targetVisit = $targetVisits->first();
            }

            // the wrong unit gets its planned visit back
            if ($wasPlanned && $source) {
                JobRecord::create([
                    'contract_id'      => $source->contract_id,
                    'elevator_unit_id' => $source->id,
                    'job_type'         => 'ppm',
                    'schedule_batch'   => $job->schedule_batch,
                    'scheduled_date'   => $job->scheduled_date,
                    'status'           => 'pending',
                    'assigned_by'      => $job->assigned_by,
                ]);
            }

            // the correct unit's unstarted visit is replaced by this work (it takes over that plan)
            $planFields = [];
            if ($targetVisit) {
                $planFields = ['schedule_batch' => $targetVisit->schedule_batch, 'assigned_by' => $targetVisit->assigned_by];
                $targetVisit->delete();
            }

            $from = $source ? $source->identification_no : '—';
            $job->update(['elevator_unit_id' => $target->id, 'contract_id' => $target->contract_id] + $planFields);
            JobRecord::where('parent_job_id', $job->id)->update(['elevator_unit_id' => $target->id, 'contract_id' => $target->contract_id]);

            TimesheetAdjustment::create([
                'job_record_id' => $job->id,
                'old_check_in'  => $job->check_in_time,
                'old_check_out' => $job->check_out_time,
                'new_check_in'  => $job->check_in_time,
                'new_check_out' => $job->check_out_time,
                'reason'        => mb_substr("Unit changed {$from} → {$target->identification_no} by {$by->type}: {$reason}", 0, 255),
                'adjusted_by'   => $by->id,
            ]);

            return $job->fresh(['unit', 'contract']);
        });
    }
}

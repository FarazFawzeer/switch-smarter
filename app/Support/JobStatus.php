<?php

namespace App\Support;

use App\Models\JobRecord;

/**
 * One place for how a job status is named and coloured, in the office and on the technician's phone.
 * The colours themselves are in public/css/status-colors.css (.st-todo, .st-active, .st-saved, .st-done, .st-late).
 */
final class JobStatus
{
    /** status => [css class, office name, phone name, icon] */
    private const META = [
        'pending'     => ['st-todo',   'Pending',     'To do',       'clock'],
        'in_progress' => ['st-active', 'In Progress', 'In progress', 'activity'],
        'on_hold'     => ['st-saved',  'Work Saved',  'Saved',       'pause-circle'],
        'completed'   => ['st-done',   'Completed',   'Done',        'check-circle'],
        'overdue'     => ['st-late',   'Overdue',     'Overdue',     'alert'],
    ];

    /** A visit that is not started becomes overdue the day AFTER its date. Today's visit is still to do. */
    public static function key(JobRecord $job): string
    {
        $notStarted = in_array($job->status, ['pending', 'overdue'], true);

        if ($notStarted && $job->scheduled_date) {
            return $job->scheduled_date->lt(today()) ? 'overdue' : 'pending';
        }

        return $job->status;
    }

    /** @return object{key: string, class: string, label: string, short: string, icon: string} */
    public static function of(JobRecord|string $job): object
    {
        $key = $job instanceof JobRecord ? self::key($job) : $job;
        $name = ucfirst(str_replace('_', ' ', $key));
        [$class, $label, $short, $icon] = self::META[$key] ?? ['st-none', $name, $name, 'clock'];

        return (object) compact('key', 'class', 'label', 'short', 'icon');
    }
}

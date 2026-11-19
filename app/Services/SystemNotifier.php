<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\User;
use App\Notifications\SystemAlert;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Rev 9 — automatic notifications when someone / something new is added:
 *  - Technician  → his Supervisor, that supervisor's Engineer, the Managers
 *  - Supervisor  → his Engineer, the Managers
 *  - Engineer    → the Managers
 *  - Project     → its Engineer (told to schedule the PPM), the route's Supervisors, the Managers and Admins
 * The person who made the change is not notified about it.
 */
class SystemNotifier
{
    public static function teamMemberAdded(User $member): void
    {
        $recipients = collect();
        $who = $member->type;

        if ($member->type === 'Technician') {
            $supervisor = $member->supervisor_id ? User::find($member->supervisor_id) : null;
            $recipients->push($supervisor);
            $recipients->push($supervisor && $supervisor->engineer_id ? User::find($supervisor->engineer_id) : null);
            $route = $member->routes()->value('route_no');
            $cats = collect($member->workCategories())->map(fn ($c) => User::WORK_CATEGORIES[$c])->implode(', ');
            $body = "{$member->name} ({$member->employee_id}) joined" . ($supervisor ? " {$supervisor->name}'s team" : '')
                . ($route ? " on route {$route}" : '') . ($cats ? " — {$cats}" : '') . '.';
        } elseif ($member->type === 'Supervisor') {
            $recipients->push($member->engineer_id ? User::find($member->engineer_id) : null);
            $body = "{$member->name} ({$member->employee_id}) was added as a supervisor.";
        } elseif ($member->type === 'Engineer') {
            $body = "{$member->name} ({$member->employee_id}) was added as an engineer.";
        } else {
            return;
        }

        $recipients = $recipients->merge(User::where('type', 'Manager')->get());

        self::send($recipients, new SystemAlert("New {$who} added", $body, route('admin.team.show', $member->id), 'team', 'user-plus'));
    }

    public static function projectAdded(Contract $contract): void
    {
        $contract->loadMissing('route:id,route_no', 'engineer:id,name');
        $route = optional($contract->route)->route_no;
        $units = $contract->elevatorUnits()->count();
        $url = route('admin.scheduling.create', $contract->id);
        $what = "{$contract->project_name} ({$units} unit" . ($units === 1 ? '' : 's') . ($route ? ", route {$route}" : '') . ')';

        // the engineer is told to schedule the PPM
        if ($contract->engineer) {
            self::send(collect([$contract->engineer]), new SystemAlert(
                'Schedule PPM for a new project',
                "New project {$what} was added to your portfolio. Please schedule its PPM.",
                $url, 'project', 'calendar'
            ));
        }

        $others = collect();
        if ($contract->route_id) {
            $others = $others->merge($contract->route->supervisors());
            // supervisors of the route's technicians
            $techSupervisorIds = $contract->route->technicians()->pluck('supervisor_id')->filter()->unique();
            $others = $others->merge(User::whereIn('id', $techSupervisorIds)->get());
        }
        $others = $others->merge(User::whereIn('type', ['Manager', 'Admin', 'Super Admin'])->get())
            ->reject(fn ($u) => $contract->assigned_engineer_id && $u->id === (int) $contract->assigned_engineer_id);

        self::send($others, new SystemAlert(
            'New project added',
            "New project {$what} was added" . ($contract->engineer ? " — engineer {$contract->engineer->name} will schedule the PPM." : '.'),
            $url, 'project', 'building'
        ));
    }

    private static function send(Collection $recipients, SystemAlert $alert): void
    {
        $actorId = Auth::id();
        $recipients = $recipients->filter()->unique('id')->reject(fn ($u) => $u->id === $actorId)->values();
        if ($recipients->isEmpty()) {
            return;
        }
        try {
            Notification::send($recipients, $alert);
        } catch (\Throwable $e) {
            // a notification problem must never stop the save itself
            Log::warning('Notification failed: ' . $e->getMessage());
        }
    }
}

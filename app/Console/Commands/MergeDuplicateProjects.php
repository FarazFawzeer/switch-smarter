<?php

namespace App\Console\Commands;

use App\Models\Contract;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Rev 9: one project uploaded twice (e.g. "ITC" 0163 + 0165) shows as two projects and needs
 * its route set twice. This finds projects with the same name + location and merges each group
 * into its oldest project: units, jobs, material requests, stock costs and renewals move over,
 * the empty duplicates are removed. Dry run unless --force.
 *
 *   php artisan projects:merge-duplicates            → list what would be merged
 *   php artisan projects:merge-duplicates --force    → merge
 *   php artisan projects:merge-duplicates --name=ITC → only that project name
 */
class MergeDuplicateProjects extends Command
{
    protected $signature = 'projects:merge-duplicates
        {--name= : Only projects with this name}
        {--force : Actually merge. Without this flag nothing is changed.}';

    protected $description = 'Merge projects that have the same name and location into one';

    private const CONTRACT_TABLES = ['elevator_units', 'jobs_records', 'material_requests', 'stock_transactions', 'contract_renewals', 'sites'];

    public function handle(): int
    {
        $groups = Contract::query()
            ->when($this->option('name'), fn ($q, $name) => $q->whereRaw('LOWER(TRIM(project_name)) = ?', [strtolower(trim($name))]))
            ->withCount('elevatorUnits')
            ->with('route:id,route_no')
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($c) => strtolower(trim($c->project_name)) . '|' . strtolower(trim((string) $c->location)))
            ->filter(fn ($g) => $g->count() > 1);

        // Different routes = maybe NOT the same work (e.g. one unit serviced by another team).
        // Those are listed for review and never merged automatically.
        $mixed = $groups->filter(fn ($g) => $g->pluck('route_id')->filter()->unique()->count() > 1);
        $groups = $groups->diffKeys($mixed);
        foreach ($mixed as $group) {
            $this->warn('SKIPPED (different routes: ' . $group->map(fn ($c) => optional($c->route)->route_no)->filter()->unique()->implode(', ')
                . ") — {$group->first()->project_name} / {$group->first()->location}. Set the same route on these projects first if they really are one project.");
        }

        if ($groups->isEmpty()) {
            $this->info('No duplicate projects found.');
            return self::SUCCESS;
        }

        // keep the project that holds most of the units (the oldest one on a tie)
        $groups = $groups->map(fn ($g) => $g->sortBy([['elevator_units_count', 'desc'], ['id', 'asc']])->values());

        foreach ($groups as $group) {
            $keep = $group->first();
            $this->line('');
            $this->line("<info>{$keep->project_name}</info> — {$keep->location}");
            $this->table(['ID', 'Contract No', 'Route', 'Units', 'Status', 'Action'], $group->map(fn ($c) => [
                $c->id, $c->contract_number, optional($c->route)->route_no ?? '—', $c->elevator_units_count, $c->status,
                $c->id === $keep->id ? 'KEEP' : 'merge into ' . $keep->contract_number,
            ])->all());
        }

        if (! $this->option('force')) {
            $this->line('');
            $this->line($groups->count() . ' project(s) have duplicates. DRY RUN — re-run with --force to merge them.');
            return self::SUCCESS;
        }

        foreach ($groups as $group) {
            $keep = $group->first();
            $duplicates = $group->slice(1);

            DB::transaction(function () use ($keep, $duplicates) {
                $ids = $duplicates->pluck('id')->all();
                foreach (self::CONTRACT_TABLES as $table) {
                    if (DB::getSchemaBuilder()->hasTable($table)) {
                        DB::table($table)->whereIn('contract_id', $ids)->update(['contract_id' => $keep->id]);
                    }
                }

                // keep the information the main project is missing
                $routeId = $keep->route_id ?: $duplicates->pluck('route_id')->filter()->first();
                $keep->update([
                    'route_id'            => $routeId,
                    'contract_start_date' => collect([$keep->contract_start_date])->merge($duplicates->pluck('contract_start_date'))->filter()->min(),
                    'contract_end_date'   => collect([$keep->contract_end_date])->merge($duplicates->pluck('contract_end_date'))->filter()->max(),
                    'number_of_elevators' => $keep->elevatorUnits()->count(),
                ]);

                Contract::whereIn('id', $ids)->delete();
            });

            $this->info("Merged {$duplicates->count()} duplicate(s) into {$keep->project_name} ({$keep->contract_number}).");
        }

        return self::SUCCESS;
    }
}

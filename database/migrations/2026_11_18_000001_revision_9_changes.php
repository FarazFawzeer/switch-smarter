<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revision 9
 *  - users.work_category becomes a list of categories ("ppm,breakdown,repair"), technicians only.
 *    Old values keep what people already did: both → ppm,breakdown · breakdown → breakdown,repair.
 *  - notifications (in-app bell: new team members, new projects to schedule …)
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('work_category', 30)->nullable()->default(null)->change();
        });

        DB::table('users')->where('type', 'Technician')->where('work_category', 'both')->update(['work_category' => 'ppm,breakdown']);
        DB::table('users')->where('type', 'Technician')->where('work_category', 'breakdown')->update(['work_category' => 'breakdown,repair']);
        DB::table('users')->where('type', '!=', 'Technician')->update(['work_category' => null]);

        // PPM by route: planned visits from this month on that nobody has started move into their
        // route's pool, so every PPM technician of the route sees them (first to start takes it).
        DB::statement("UPDATE jobs_records j JOIN contracts c ON c.id = j.contract_id
            SET j.assigned_technician_id = NULL
            WHERE j.job_type = 'ppm' AND j.parent_job_id IS NULL AND j.check_in_time IS NULL
              AND j.status IN ('pending', 'overdue') AND c.route_id IS NOT NULL
              AND j.scheduled_date >= ?
              AND (j.schedule_batch IS NOT NULL OR j.assigned_by IS NULL
                   OR NOT EXISTS (SELECT 1 FROM users ab WHERE ab.id = j.assigned_by AND ab.type = 'Technician'))",
            [now()->startOfMonth()->toDateString()]);

        // "Auto-generated monthly PPM visit" was filler text, not a real issue description
        DB::table('jobs_records')->where('description', 'Auto-generated monthly PPM visit')->update(['description' => null]);

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('notifications');

        DB::table('users')->where('work_category', 'like', '%ppm%')->update(['work_category' => 'both']);
        DB::table('users')->whereNotNull('work_category')->where('work_category', 'not like', '%ppm%')->update(['work_category' => 'breakdown']);
        DB::table('users')->whereNull('work_category')->update(['work_category' => 'both']);
        Schema::table('users', function (Blueprint $table) {
            $table->string('work_category', 20)->default('both')->nullable(false)->change();
        });
    }
};

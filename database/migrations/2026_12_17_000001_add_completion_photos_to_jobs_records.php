<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extra completion photos (the first photo stays in completion_photo).
 * Adds one empty, nullable column — no existing data is touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('jobs_records', 'completion_photos')) {
            Schema::table('jobs_records', function (Blueprint $table) {
                $table->json('completion_photos')->nullable()->after('completion_photo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('jobs_records', 'completion_photos')) {
            Schema::table('jobs_records', function (Blueprint $table) {
                $table->dropColumn('completion_photos');
            });
        }
    }
};

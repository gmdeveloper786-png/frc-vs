<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('enrollment_schedules')
            ->where('status', 'in_progress')
            ->update([
                'status'     => 'scheduled',
                'started_at' => null,
                'started_by' => null,
            ]);

        DB::table('enrollment_schedule_occurrences')
            ->where('status', 'in_progress')
            ->update([
                'status'     => 'scheduled',
                'started_at' => null,
                'started_by' => null,
            ]);
    }

    public function down(): void
    {
        // Irreversible data normalization — in_progress is no longer used.
    }
};

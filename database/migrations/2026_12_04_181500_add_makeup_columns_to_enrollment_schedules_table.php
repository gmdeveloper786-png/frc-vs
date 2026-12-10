<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollment_schedules', function (Blueprint $table): void {
            $table->boolean('is_makeup')->default(false)->after('status');
            $table->foreignId('makeup_for_schedule_id')
                ->nullable()
                ->after('is_makeup')
                ->constrained('enrollment_schedules')
                ->nullOnDelete();
            $table->date('makeup_for_date')->nullable()->after('makeup_for_schedule_id');

            $table->index(['makeup_for_schedule_id', 'makeup_for_date'], 'idx_es_makeup_source');
            $table->index(['therapist_id', 'session_date', 'time_slot'], 'idx_es_therapist_session_date_slot');
        });
    }

    public function down(): void
    {
        Schema::table('enrollment_schedules', function (Blueprint $table): void {
            $table->dropForeign(['makeup_for_schedule_id']);
            $table->dropIndex('idx_es_makeup_source');
            $table->dropIndex('idx_es_therapist_session_date_slot');
            $table->dropColumn(['is_makeup', 'makeup_for_schedule_id', 'makeup_for_date']);
        });
    }
};

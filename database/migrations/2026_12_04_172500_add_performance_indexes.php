<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollment_schedules', function (Blueprint $table): void {
            $table->index(['therapist_id', 'day', 'time_slot'], 'idx_es_therapist_day_slot');
            $table->index(['enrollment_id', 'day', 'time_slot'], 'idx_es_enrollment_day_slot');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->index('payment_method', 'idx_payments_method');
        });

        Schema::table('assessments', function (Blueprint $table): void {
            $table->index('cancelled_previous_status', 'idx_assessments_cancelled_prev_status');
            $table->index(['therapist_id', 'status', 'date'], 'idx_assessments_therapist_status_date');
        });
    }

    public function down(): void
    {
        Schema::table('enrollment_schedules', function (Blueprint $table): void {
            $table->dropIndex('idx_es_therapist_day_slot');
            $table->dropIndex('idx_es_enrollment_day_slot');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('idx_payments_method');
        });

        Schema::table('assessments', function (Blueprint $table): void {
            $table->dropIndex('idx_assessments_cancelled_prev_status');
            $table->dropIndex('idx_assessments_therapist_status_date');
        });
    }
};

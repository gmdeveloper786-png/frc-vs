<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_daily_progress_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_schedule_id')->constrained('enrollment_schedules')->cascadeOnDelete();
            $table->date('occurrence_date');
            $table->unsignedSmallInteger('session_number');
            $table->text('daily_progress');
            $table->json('child_behaviours')->nullable();
            $table->string('support_level', 32);
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['enrollment_schedule_id', 'occurrence_date'], 'session_daily_progress_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_daily_progress_notes');
    }
};

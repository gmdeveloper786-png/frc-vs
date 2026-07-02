<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quarterly_progress_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('therapist_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('total_sessions')->default(0);
            $table->date('report_date');
            $table->text('progress_overview');
            $table->json('key_areas');
            $table->string('overall_rating', 64);
            $table->text('recommendations');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['therapist_id', 'report_date']);
            $table->index(['child_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quarterly_progress_reports');
    }
};

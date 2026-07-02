<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_feedback_forms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('child_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('child_name');
            $table->string('parent_name')->nullable();
            $table->date('feedback_date');
            $table->json('progress_evaluation');
            $table->string('satisfaction_level');
            $table->string('therapy_needs_met');
            $table->string('recommend_services');
            $table->text('positive_changes');
            $table->text('concerns_recommendations')->nullable();
            $table->string('overall_rating');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['child_id', 'feedback_date']);
            $table->index(['child_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_feedback_forms');
    }
};

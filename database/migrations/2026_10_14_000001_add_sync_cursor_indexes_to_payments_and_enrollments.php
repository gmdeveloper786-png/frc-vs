<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supports the (updated_at, id) cursor of the read-only accounting integration
 * endpoints. Adds indexes only; no data is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['updated_at', 'id'], 'payments_updated_at_id_index');
        });
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->index(['updated_at', 'id'], 'enrollments_updated_at_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('payments_updated_at_id_index');
        });
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropIndex('enrollments_updated_at_id_index');
        });
    }
};

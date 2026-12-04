<?php

use App\Support\PakistaniNic;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $seen = [];

        DB::table('therapist_profiles')
            ->whereNotNull('cnic_number')
            ->orderBy('id')
            ->get(['id', 'cnic_number'])
            ->each(function ($row) use (&$seen): void {
                $trimmed = trim((string) $row->cnic_number);
                $normalized = $trimmed === '' ? null : PakistaniNic::normalize($trimmed);

                if ($normalized !== null) {
                    if (isset($seen[$normalized])) {
                        $normalized = null;
                    } else {
                        $seen[$normalized] = true;
                    }
                }

                if ($normalized !== $row->cnic_number) {
                    DB::table('therapist_profiles')
                        ->where('id', $row->id)
                        ->update(['cnic_number' => $normalized]);
                }
            });

        Schema::table('therapist_profiles', function (Blueprint $table): void {
            $table->unique('cnic_number', 'uq_therapist_profiles_cnic_number');
        });
    }

    public function down(): void
    {
        Schema::table('therapist_profiles', function (Blueprint $table): void {
            $table->dropUnique('uq_therapist_profiles_cnic_number');
        });
    }
};

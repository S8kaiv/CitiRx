<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cohorts', function (Blueprint $table): void {
            $table->string('class_code', 16)->nullable()->unique()->after('academic_year');
            $table->boolean('class_code_enabled')->default(true)->after('class_code');
        });

        // Backfill existing cohorts with unique typo-safe class codes (omits 0/O/1/I/L).
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $used = [];

        foreach (DB::table('cohorts')->select('cohort_id')->get() as $row) {
            do {
                $part1 = '';
                $part2 = '';
                for ($i = 0; $i < 4; $i++) {
                    $part1 .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }
                for ($i = 0; $i < 2; $i++) {
                    $part2 .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }
                $code = "RX-{$part1}-{$part2}";
            } while (isset($used[$code]));

            $used[$code] = true;

            DB::table('cohorts')
                ->where('cohort_id', $row->cohort_id)
                ->update([
                    'class_code' => $code,
                    'class_code_enabled' => true,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('cohorts', function (Blueprint $table): void {
            $table->dropUnique(['class_code']);
            $table->dropColumn(['class_code', 'class_code_enabled']);
        });
    }
};

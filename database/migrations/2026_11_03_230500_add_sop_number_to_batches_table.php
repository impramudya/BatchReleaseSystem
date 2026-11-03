<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->string('sop_number', 100)->nullable()->after('production_line_id');
        });

        // Backfill existing batches so their historical SOP numbers are permanently preserved
        $lines = DB::table('production_lines')->get()->keyBy('id');
        $batches = DB::table('batches')->get(['id', 'production_line_id']);

        foreach ($batches as $batch) {
            $line = $lines->get($batch->production_line_id);
            $sopNumber = $line?->sop_number ?: match ($line?->code) {
                'inhouse_bottling' => 'SOP-QA-G012.06L2',
                'inhouse_stripping' => 'SOP-QA-G012.06L1',
                'toll_out' => 'SOP-QA-G012.06L3',
                default => 'SOP-QA-G012.06',
            };

            DB::table('batches')->where('id', $batch->id)->update(['sop_number' => $sopNumber]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn('sop_number');
        });
    }
};

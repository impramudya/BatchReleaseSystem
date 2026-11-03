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
        Schema::table('production_lines', function (Blueprint $table) {
            $table->string('sop_number', 100)->nullable()->after('name');
        });

        // Set default SOP numbers for existing production lines
        DB::table('production_lines')->where('code', 'inhouse')->update(['sop_number' => 'SOP-QA-G012.06']);
        DB::table('production_lines')->where('code', 'inhouse_stripping')->update(['sop_number' => 'SOP-QA-G012.06L1']);
        DB::table('production_lines')->where('code', 'inhouse_bottling')->update(['sop_number' => 'SOP-QA-G012.06L2']);
        DB::table('production_lines')->where('code', 'toll_out')->update(['sop_number' => 'SOP-QA-G012.06L3']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('production_lines', function (Blueprint $table) {
            $table->dropColumn('sop_number');
        });
    }
};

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
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE batches MODIFY status ENUM('draft', 'submitted', 'waiting_manager', 'released', 'rejected', 'reopened') NOT NULL DEFAULT 'draft'");
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE batches DROP CONSTRAINT IF EXISTS batches_status_check");
            DB::statement("ALTER TABLE batches ADD CONSTRAINT batches_status_check CHECK (status IN ('draft', 'submitted', 'waiting_manager', 'released', 'rejected', 'reopened'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE batches MODIFY status ENUM('draft', 'submitted', 'waiting_manager', 'released', 'rejected') NOT NULL DEFAULT 'draft'");
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE batches DROP CONSTRAINT IF EXISTS batches_status_check");
            DB::statement("ALTER TABLE batches ADD CONSTRAINT batches_status_check CHECK (status IN ('draft', 'submitted', 'waiting_manager', 'released', 'rejected'))");
        }
    }
};

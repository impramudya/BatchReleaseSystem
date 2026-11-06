<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE batches MODIFY status ENUM('draft', 'submitted', 'waiting_manager', 'released', 'rejected', 'reopened', 'returned') NOT NULL DEFAULT 'draft'");
            DB::statement("ALTER TABLE batch_approvals MODIFY status ENUM('approved', 'pending', 'rejected', 'returned') NOT NULL DEFAULT 'pending'");
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE batches DROP CONSTRAINT IF EXISTS batches_status_check");
            DB::statement("ALTER TABLE batches ADD CONSTRAINT batches_status_check CHECK (status IN ('draft', 'submitted', 'waiting_manager', 'released', 'rejected', 'reopened', 'returned'))");
            DB::statement("ALTER TABLE batch_approvals DROP CONSTRAINT IF EXISTS batch_approvals_status_check");
            DB::statement("ALTER TABLE batch_approvals ADD CONSTRAINT batch_approvals_status_check CHECK (status IN ('approved', 'pending', 'rejected', 'returned'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE batch_approvals MODIFY status ENUM('approved', 'pending', 'rejected') NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE batches MODIFY status ENUM('draft', 'submitted', 'waiting_manager', 'released', 'rejected', 'reopened') NOT NULL DEFAULT 'draft'");
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE batches DROP CONSTRAINT IF EXISTS batches_status_check");
            DB::statement("ALTER TABLE batches ADD CONSTRAINT batches_status_check CHECK (status IN ('draft', 'submitted', 'waiting_manager', 'released', 'rejected', 'reopened'))");
            DB::statement("ALTER TABLE batch_approvals DROP CONSTRAINT IF EXISTS batch_approvals_status_check");
            DB::statement("ALTER TABLE batch_approvals ADD CONSTRAINT batch_approvals_status_check CHECK (status IN ('approved', 'pending', 'rejected'))");
        }
    }
};

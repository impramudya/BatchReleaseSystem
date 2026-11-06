<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('batch_approvals', function (Blueprint $table) {
            $table->index('batch_id', 'batch_approvals_batch_id_idx');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->index('product_id', 'batches_product_id_idx');
            $table->index('production_line_id', 'batches_production_line_id_idx');
            $table->index('created_by', 'batches_created_by_idx');
        });

        Schema::table('checklist_questions', function (Blueprint $table) {
            $table->index('parent_id', 'checklist_questions_parent_id_idx');
        });

        Schema::table('password_histories', function (Blueprint $table) {
            $table->index('user_id', 'password_histories_user_id_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('password_histories', function (Blueprint $table) {
            $table->dropIndex('password_histories_user_id_idx');
        });

        Schema::table('checklist_questions', function (Blueprint $table) {
            $table->dropIndex('checklist_questions_parent_id_idx');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropIndex('batches_product_id_idx');
            $table->dropIndex('batches_production_line_id_idx');
            $table->dropIndex('batches_created_by_idx');
        });

        Schema::table('batch_approvals', function (Blueprint $table) {
            $table->dropIndex('batch_approvals_batch_id_idx');
        });
    }
};

<?php

namespace Tests\Feature;

use App\Http\Controllers\BatchRepositoryController;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\BatchApproval;
use App\Models\BatchEvaluationAnswer;
use App\Models\ChecklistCategory;
use App\Models\ChecklistQuestion;
use App\Models\Product;
use App\Models\ProductionLine;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostgreSqlMigrationRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql.database' => 'batch_release_system',
            'database.connections.pgsql.host' => '127.0.0.1',
            'database.connections.pgsql.port' => '3012',
            'database.connections.pgsql.username' => 'postgres',
            'database.connections.pgsql.password' => 'root',
        ]);
        DB::purge('pgsql');
    }

    public function test_01_database_connection_is_postgresql(): void
    {
        $connection = DB::connection();
        $this->assertEquals('pgsql', $connection->getDriverName());

        $version = DB::select("SELECT version()")[0]->version;
        $this->assertStringContainsString('PostgreSQL', $version);
    }

    public function test_02_users_and_password_integrity(): void
    {
        $users = User::all();
        $this->assertGreaterThanOrEqual(8, $users->count());

        $admin = User::whereIn('role', ['Admin', 'System Administrator'])->first();
        $supervisor = User::where('role', 'Supervisor')->first();
        $manager = User::where('role', 'Manager')->first();

        $this->assertNotNull($admin, 'Admin user exists');
        $this->assertNotNull($supervisor, 'Supervisor user exists');
        $this->assertNotNull($manager, 'Manager user exists');

        // Verify password hashes are valid bcrypt
        $this->assertStringStartsWith('$2y$', $admin->password);
    }

    public function test_03_master_data_integrity(): void
    {
        $products = Product::all();
        $lines = ProductionLine::all();
        $categories = ChecklistCategory::all();
        $questions = ChecklistQuestion::all();

        $this->assertGreaterThan(0, $products->count());
        $this->assertGreaterThan(0, $lines->count());
        $this->assertGreaterThan(0, $categories->count());
        $this->assertGreaterThan(0, $questions->count());

        $firstProduct = $products->first();
        $this->assertNotEmpty($firstProduct->name);
    }

    public function test_04_batch_workflow_and_enum_check_constraints(): void
    {
        $admin = User::whereIn('role', ['Admin', 'System Administrator'])->first();
        $supervisor = User::where('role', 'Supervisor')->first();
        $product = Product::first();
        $line = ProductionLine::first();
        $question = ChecklistQuestion::first();

        $uniqueBatchNumber = 'TEST-PG-' . time() . '-' . rand(100, 999);

        // 1. Create draft batch
        $batch = Batch::create([
            'product_id' => $product->id,
            'production_line_id' => $line->id,
            'batch_number' => $uniqueBatchNumber,
            'manufacturer' => 'Test Pharma',
            'production_type' => 'in_house',
            'batch_date' => now()->toDateString(),
            'supervisor_id' => $supervisor->id,
            'keterangan' => 'PostgreSQL migration test batch',
            'status' => 'draft',
            'created_by' => $admin->id,
            'sop_number' => 'SOP/TEST/001',
        ]);

        $this->assertNotNull($batch->id);
        $this->assertEquals('draft', $batch->status);

        // 2. Add evaluation answer (C/NC/N/A)
        $answer = BatchEvaluationAnswer::create([
            'batch_id' => $batch->id,
            'checklist_question_id' => $question->id,
            'status' => 'C',
            'keterangan' => 'Compliant on PostgreSQL test',
        ]);
        $this->assertNotNull($answer->id);

        // 3. Status transitions across all enum values
        $statuses = ['submitted', 'waiting_manager', 'returned', 'reopened', 'rejected', 'released'];
        foreach ($statuses as $st) {
            $batch->status = $st;
            if ($st === 'released') {
                $batch->released_at = now();
            }
            $batch->save();
            $this->assertEquals($st, $batch->fresh()->status);
        }

        // 4. Test BatchApproval workflow
        $approval = BatchApproval::create([
            'batch_id' => $batch->id,
            'step' => 'supervisor',
            'order_no' => 1,
            'user_id' => $supervisor->id,
            'status' => 'approved',
            'note' => 'Approved in PostgreSQL test',
            'acted_at' => now(),
        ]);
        $this->assertNotNull($approval->id);

        // Test approval status 'returned'
        $approval->status = 'returned';
        $approval->save();
        $this->assertEquals('returned', $approval->fresh()->status);

        // Clean up test records
        $answer->delete();
        $approval->delete();
        $batch->delete();
    }

    public function test_05_pdf_generation_compatibility(): void
    {
        $existingBatch = Batch::with(['product', 'productionLine', 'supervisor', 'answers', 'approvals.user'])->first();
        $this->assertNotNull($existingBatch, 'An existing batch is required for PDF test');

        $controller = app(BatchRepositoryController::class);
        $method = new \ReflectionMethod(BatchRepositoryController::class, 'buildBatchPdf');
        $method->setAccessible(true);
        $pdf = $method->invoke($controller, $existingBatch);

        $output = $pdf->output();
        $this->assertNotEmpty($output);
        $this->assertStringStartsWith('%PDF', $output);
    }

    public function test_06_audit_trail_and_activity_logs(): void
    {
        $admin = User::whereIn('role', ['Admin', 'System Administrator'])->first();

        $log = ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'DATABASE_MIGRATION_VERIFIED',
            'action_label' => 'Database Migration Test',
            'target_type' => 'System',
            'target_id' => 1,
            'details' => 'Tested PostgreSQL activity log logging on port 3012',
            'ip_address' => '127.0.0.1',
        ]);

        $this->assertNotNull($log->id);
        $freshLog = ActivityLog::find($log->id);
        $this->assertEquals('DATABASE_MIGRATION_VERIFIED', $freshLog->action);
        $this->assertEquals('Database Migration Test', $freshLog->action_label);

        $log->delete();
    }

    public function test_07_database_transactions_and_rollback(): void
    {
        $initialBatchCount = Batch::count();

        try {
            DB::transaction(function () {
                $product = Product::first();
                $admin = User::first();

                Batch::create([
                    'product_id' => $product->id,
                    'batch_number' => 'ROLLBACK-TEST-' . time(),
                    'manufacturer' => 'Test Rollback',
                    'production_type' => 'in_house',
                    'batch_date' => now()->toDateString(),
                    'status' => 'draft',
                    'created_by' => $admin->id,
                ]);

                throw new \Exception('Forced exception to trigger rollback');
            });
        } catch (\Exception $e) {
            // Expected
        }

        $this->assertEquals($initialBatchCount, Batch::count(), 'Transaction rollback preserved table state');
    }

    public function test_08_database_constraints_integrity(): void
    {
        $this->expectException(QueryException::class);
        Batch::create([
            'product_id' => 9999999, // Non-existent product
            'batch_number' => 'INVALID-FK-' . time(),
            'manufacturer' => 'Invalid FK',
            'production_type' => 'in_house',
            'batch_date' => now()->toDateString(),
            'status' => 'draft',
        ]);
    }

    public function test_09_unique_constraint_integrity(): void
    {
        $existingBatch = Batch::first();
        $this->assertNotNull($existingBatch);

        $this->expectException(QueryException::class);
        Batch::create([
            'product_id' => $existingBatch->product_id,
            'batch_number' => $existingBatch->batch_number,
            'manufacturer' => 'Duplicate Test',
            'production_type' => 'in_house',
            'batch_date' => now()->toDateString(),
            'status' => 'draft',
        ]);
    }

    public function test_10_electronic_signature_authentication_on_approval(): void
    {
        $supervisor = User::where('role', 'Supervisor')->first();
        $this->assertNotNull($supervisor);

        $product = Product::first();
        $line = ProductionLine::first();

        $batch = Batch::create([
            'product_id' => $product->id,
            'production_line_id' => $line->id,
            'batch_number' => 'ESIGN-TEST-' . time(),
            'manufacturer' => 'Pharma Test',
            'production_type' => 'in_house',
            'batch_date' => now()->toDateString(),
            'supervisor_id' => $supervisor->id,
            'status' => 'submitted',
        ]);

        BatchApproval::create([
            'batch_id' => $batch->id,
            'step' => 'supervisor',
            'order_no' => 1,
            'status' => 'pending',
        ]);

        // Wrong password attempt
        $response = $this->actingAs($supervisor)->post(route('task-approval.approve', $batch), [
            'password' => 'WrongPassword123!',
            'laporan_penyimpangan' => 'tidak',
            'change_control' => 'tidak',
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals('submitted', $batch->fresh()->status);

        $batch->approvals()->delete();
        $batch->delete();
    }

    public function test_11_audit_trail_role_protection(): void
    {
        $admin = User::where('role', 'Admin')->first();

        if ($admin) {
            $admin->update(['password_changed_at' => now(), 'status' => 'active', 'locked_at' => null]);
            // Admin role is allowed to view audit trail (read-only)
            $response = $this->actingAs($admin)->get(route('audit-trail.index'));
            $response->assertStatus(200);

            // Admin is denied from exporting audit trail
            $responseExcel = $this->actingAs($admin)->get(route('audit-trail.export-excel'));
            $responseExcel->assertStatus(403);

            $responsePdf = $this->actingAs($admin)->get(route('audit-trail.export-pdf'));
            $responsePdf->assertStatus(403);
        }

        $supervisor = User::where('role', 'Supervisor')->first();
        if ($supervisor) {
            $supervisor->update(['password_changed_at' => now(), 'status' => 'active', 'locked_at' => null]);
            // Supervisor is allowed to view and export
            $response = $this->actingAs($supervisor)->get(route('audit-trail.index'));
            $response->assertStatus(200);
        }
    }
}

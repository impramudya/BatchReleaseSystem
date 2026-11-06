<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$mysql = DB::connection('mysql');
$pgsql = DB::connection('pgsql');

// Tables to migrate in logical order
$tables = [
    'users',
    'password_histories',
    'password_reset_tokens',
    'categories',
    'production_lines',
    'products',
    'checklist_categories',
    'checklist_questions',
    'batches',
    'batch_evaluation_answers',
    'batch_approvals',
    'activity_logs',
    'login_logs',
    'notifications',
    'sessions',
    'cache',
    'cache_locks',
    'jobs',
    'job_batches',
    'failed_jobs'
];

echo "Starting data migration from MySQL to PostgreSQL...\n";
echo "--------------------------------------------------\n";

try {
    // Disable FK constraints check during migration
    $pgsql->statement("SET session_replication_role = 'replica';");

    foreach ($tables as $table) {
        // Clear any existing target table data just in case
        $pgsql->table($table)->truncate();

        // Read records from MySQL
        $records = $mysql->table($table)->get()->map(function ($item) {
            return (array) $item;
        })->toArray();

        $count = count($records);
        echo sprintf("Migrating %-26s : %5d records ... ", $table, $count);

        if ($count > 0) {
            // Insert in chunks of 200
            foreach (array_chunk($records, 200) as $chunk) {
                $pgsql->table($table)->insert($chunk);
            }
        }

        // Reset sequence if table has serial id
        if (Schema::connection('pgsql')->hasColumn($table, 'id')) {
            $hasSeq = $pgsql->select("SELECT pg_get_serial_sequence('{$table}', 'id') as seq")[0]->seq ?? null;
            if ($hasSeq) {
                $pgsql->statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM \"{$table}\"), 1), (SELECT MAX(id) IS NOT NULL FROM \"{$table}\"))");
            }
        }

        echo "DONE\n";
    }

    // Re-enable FK constraints
    $pgsql->statement("SET session_replication_role = 'origin';");
    echo "--------------------------------------------------\n";
    echo "Data migration completed successfully!\n\n";

} catch (\Throwable $e) {
    // Re-enable FK constraints even on error
    try {
        $pgsql->statement("SET session_replication_role = 'origin';");
    } catch (\Throwable $ignored) {}
    echo "\nFATAL ERROR during data migration: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

// Verification Phase
echo "VERIFICATION TABLE RECORD COUNTS:\n";
echo sprintf("%-28s | %-12s | %-12s | %-8s\n", "Table", "MySQL Count", "PgSQL Count", "Status");
echo str_repeat("-", 68) . "\n";

$allMatched = true;
foreach ($tables as $table) {
    $mCount = $mysql->table($table)->count();
    $pCount = $pgsql->table($table)->count();
    $status = ($mCount === $pCount) ? "MATCH" : "MISMATCH";
    if ($status !== "MATCH") {
        $allMatched = false;
    }
    echo sprintf("%-28s | %-12d | %-12d | %-8s\n", $table, $mCount, $pCount, $status);
}

echo str_repeat("-", 68) . "\n";
if ($allMatched) {
    echo "SUCCESS: All table record counts match perfectly (100% integrity).\n";
} else {
    echo "WARNING: Record count mismatch detected!\n";
    exit(1);
}

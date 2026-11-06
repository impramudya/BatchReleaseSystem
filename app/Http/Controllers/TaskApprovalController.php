<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\BatchApproval;
use App\Models\User;
use App\Notifications\BatchStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class TaskApprovalController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $role = $user?->role;

        $base = Batch::query()->with([
            'product:id,name,product_code',
            'productionLine:id,name,code,parent_id',
            'creator:id,name,initial',
            'supervisor:id,name,initial',
            'manager:id,name,initial'
        ]);

        if ($role === 'Supervisor') {
            $pendingBatches = (clone $base)
                ->where('status', 'submitted')
                ->where('supervisor_id', $user->id)
                ->orderByDesc('id')
                ->get();
            $canAct = true;
        } elseif ($role === 'Manager') {
            $pendingBatches = (clone $base)
                ->where('status', 'waiting_manager')
                ->where('manager_id', $user->id)
                ->orderByDesc('id')
                ->get();
            $canAct = true;
        } else {
            $pendingBatches = (clone $base)
                ->whereIn('status', ['submitted', 'waiting_manager'])
                ->orderByDesc('id')
                ->get();
            $canAct = false;
        }

        $approvalStats = BatchApproval::query()
            ->when($role === 'Supervisor', fn ($q) => $q->where('step', 'supervisor')->where('user_id', $user->id))
            ->when($role === 'Manager', fn ($q) => $q->where('step', 'manager')->where('user_id', $user->id))
            ->when(! in_array($role, ['Supervisor', 'Manager']), fn ($q) => $q->where('step', '!=', 'admin'))
            ->whereIn('status', ['approved', 'rejected'])
            ->selectRaw("
                COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
                COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count
            ")
            ->first();

        $approvedCount = (int) ($approvalStats->approved_count ?? 0);
        $rejectedCount = (int) ($approvalStats->rejected_count ?? 0);

        return view('task-approval.index', [
            'pendingBatches' => $pendingBatches,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'canAct' => $canAct,
        ]);
    }

    public function approve(Request $request, Batch $batch): RedirectResponse
    {
        $user = $request->user();
        $step = $this->currentStepFor($batch);
        $this->authorizeAction($batch, $user, $step);

        $validationRules = [
            'note' => ['nullable', 'string'],
            'password' => ['required', 'string'],
        ];

        if ($step === 'supervisor') {
            $validationRules['laporan_penyimpangan'] = ['required', 'in:ada,tidak'];
            $validationRules['change_control'] = ['required', 'in:ada,tidak'];
            $validationRules['penyimpangan_nomor'] = ['nullable', 'array'];
            $validationRules['penyimpangan_status'] = ['nullable', 'array'];
            $validationRules['change_control_nomor'] = ['nullable', 'array'];
            $validationRules['change_control_status'] = ['nullable', 'array'];
        }

        $validated = $request->validate($validationRules);

        // Electronic Signature Authentication (21 CFR Part 11)
        if (! Hash::check($validated['password'], $user->password)) {
            return back()->with('error', 'Electronic Signature failed: Incorrect account password.')->withInput();
        }

        $penyimpanganItems = null;
        $changeControlItems = null;

        if ($step === 'supervisor') {
            $penyimpanganItems = $this->parseTableItems(
                $validated['laporan_penyimpangan'],
                (array) $request->input('penyimpangan_nomor', []),
                (array) $request->input('penyimpangan_status', [])
            );
            $changeControlItems = $this->parseTableItems(
                $validated['change_control'],
                (array) $request->input('change_control_nomor', []),
                (array) $request->input('change_control_status', [])
            );
        }

        try {
            DB::transaction(function () use ($batch, $user, $step, $validated, $penyimpanganItems, $changeControlItems) {
                $lockedBatch = Batch::where('id', $batch->id)->lockForUpdate()->first();
                if (!$lockedBatch) {
                    throw new \RuntimeException('Batch not found.');
                }

                $expectedStatus = $step === 'supervisor' ? 'submitted' : 'waiting_manager';
                if ($lockedBatch->status !== $expectedStatus) {
                    throw new \RuntimeException("Batch is no longer awaiting approval (current status: {$lockedBatch->status}).");
                }

                $affected = BatchApproval::where('batch_id', $lockedBatch->id)
                    ->where('step', $step)
                    ->where('status', 'pending')
                    ->update([
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'status' => 'approved',
                        'note' => $validated['note'] ?? null,
                        'acted_at' => now(),
                    ]);

                if ($affected === 0) {
                    throw new \RuntimeException('Pending approval record was not found or has already been processed.');
                }

                if ($step === 'supervisor') {
                    $lockedBatch->update([
                        'status' => 'waiting_manager',
                        'supervisor_id' => $user->id,
                        'supervisor_name' => $user->name,
                        'laporan_penyimpangan' => $validated['laporan_penyimpangan'],
                        'penyimpangan_items' => $penyimpanganItems,
                        'change_control' => $validated['change_control'],
                        'change_control_items' => $changeControlItems,
                    ]);

                    // Naik ke tahap Manager -> notif ke manager yang dipilih di batch ini
                    $manager = User::find($lockedBatch->manager_id) ?: $lockedBatch->manager;
                    if ($manager) {
                        try {
                            $manager->notify(new BatchStatusNotification(
                                $lockedBatch,
                                "[Action Required] Batch #{$lockedBatch->batch_number} - Final Approval Required",
                                "Batch #{$lockedBatch->batch_number} has been reviewed and approved by Supervisor " . $user->name . " and is now awaiting your final approval.",
                                route('task-approval.index')
                            ));
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::error('Failed sending email to manager: ' . $e->getMessage());
                        }
                    }
                } elseif ($step === 'manager') {
                    $lockedBatch->update([
                        'status' => 'released',
                        'manager_id' => $user->id,
                        'manager_name' => $user->name,
                        'released_at' => now(),
                    ]);

                    // Selesai semua approval -> notif ke pembuat batch
                    $creator = User::find($lockedBatch->created_by) ?: $lockedBatch->creator;
                    if ($creator) {
                        try {
                            $creator->notify(new BatchStatusNotification(
                                $lockedBatch,
                                "Batch #{$lockedBatch->batch_number} has been Released",
                                "Batch #{$lockedBatch->batch_number} has been approved by Manager " . $user->name . " and is now released.",
                                route('batch-repository.show', $lockedBatch)
                            ));
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::error('Failed sending email to creator: ' . $e->getMessage());
                        }
                    }
                }
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'Approval failed: ' . $e->getMessage())->withInput();
        }

        return back()->with('status', 'Batch successfully approved.');
    }

    public function reject(Request $request, Batch $batch): RedirectResponse
    {
        $user = $request->user();
        $step = $this->currentStepFor($batch);
        $this->authorizeAction($batch, $user, $step);

        $validated = $request->validate([
            'note' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Electronic Signature Authentication (21 CFR Part 11)
        if (! Hash::check($validated['password'], $user->password)) {
            return back()->with('error', 'Electronic Signature failed: Incorrect account password.')->withInput();
        }

        try {
            DB::transaction(function () use ($batch, $user, $step, $validated) {
                $lockedBatch = Batch::where('id', $batch->id)->lockForUpdate()->first();
                if (!$lockedBatch || !in_array($lockedBatch->status, ['submitted', 'waiting_manager'], true)) {
                    throw new \RuntimeException('Batch is no longer awaiting approval.');
                }

                $affected = BatchApproval::where('batch_id', $lockedBatch->id)
                    ->where('step', $step)
                    ->where('status', 'pending')
                    ->update([
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'status' => 'rejected',
                        'note' => $validated['note'],
                        'acted_at' => now(),
                    ]);

                if ($affected === 0) {
                    throw new \RuntimeException('Pending approval record was not found or has already been processed.');
                }

                $batchUpdates = ['status' => 'rejected'];
                if ($step === 'supervisor') {
                    $batchUpdates['supervisor_id'] = $user->id;
                    $batchUpdates['supervisor_name'] = $user->name;
                } elseif ($step === 'manager') {
                    $batchUpdates['manager_id'] = $user->id;
                    $batchUpdates['manager_name'] = $user->name;
                }
                $lockedBatch->update($batchUpdates);

                // Ditolak di step manapun -> notif ke pembuat batch
                $creator = User::find($lockedBatch->created_by) ?: $lockedBatch->creator;
                if ($creator) {
                    try {
                        $creator->notify(new BatchStatusNotification(
                            $lockedBatch,
                            "Batch #{$lockedBatch->batch_number} has been Rejected",
                            "Batch #{$lockedBatch->batch_number} was rejected at the " . ucfirst($step) . " stage by " . $user->name . ". Reason: " . $validated['note'],
                            route('batch-form.edit', $lockedBatch)
                        ));
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('Failed sending rejection email: ' . $e->getMessage());
                    }
                }
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'Rejection failed: ' . $e->getMessage())->withInput();
        }

        return back()->with('status', 'Batch has been rejected.');
    }

    public function return(Request $request, Batch $batch): RedirectResponse
    {
        $user = $request->user();
        $step = $this->currentStepFor($batch);
        $this->authorizeAction($batch, $user, $step);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:65535'],
            'password' => ['required', 'string'],
        ]);

        // Electronic Signature Authentication (21 CFR Part 11)
        if (! Hash::check($validated['password'], $user->password)) {
            return back()->with('error', 'Electronic Signature failed: Incorrect account password.')->withInput();
        }

        try {
            DB::transaction(function () use ($batch, $user, $step, $validated, $request) {
                $lockedBatch = Batch::where('id', $batch->id)->lockForUpdate()->first();
                if (!$lockedBatch || !in_array($lockedBatch->status, ['submitted', 'waiting_manager'], true)) {
                    throw new \RuntimeException('Batch is no longer awaiting approval.');
                }

                $pendingApproval = BatchApproval::where('batch_id', $lockedBatch->id)
                    ->where('step', $step)
                    ->where('status', 'pending')
                    ->first();

                if (!$pendingApproval) {
                    throw new \RuntimeException('Pending approval record was not found or has already been processed.');
                }

            $now = now();
            $pendingApproval->update([
                'user_id' => $user->id,
                'user_name' => $user->name,
                'status' => 'returned',
                'note' => $validated['note'],
                'acted_at' => $now,
            ]);

            if ($step === 'manager') {
                // Manager returns to Supervisor
                $maxOrder = (int) ($lockedBatch->approvals()->max('order_no') ?? 3);

                DB::table('batch_approvals')->insert([
                    [
                        'batch_id' => $lockedBatch->id,
                        'step' => 'supervisor',
                        'order_no' => $maxOrder + 1,
                        'user_id' => $lockedBatch->supervisor_id,
                        'user_name' => $lockedBatch->supervisor_name,
                        'status' => 'pending',
                        'note' => null,
                        'acted_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'batch_id' => $lockedBatch->id,
                        'step' => 'manager',
                        'order_no' => $maxOrder + 2,
                        'user_id' => $lockedBatch->manager_id,
                        'user_name' => $lockedBatch->manager_name,
                        'status' => 'pending',
                        'note' => null,
                        'acted_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);

                $lockedBatch->update([
                    'status' => 'submitted',
                    'manager_id' => $user->id,
                    'manager_name' => $user->name,
                ]);

                \App\Models\ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'return',
                    'action_label' => 'Return Batch',
                    'target_type' => 'Batch',
                    'target_id' => $lockedBatch->id,
                    'details' => "Batch #{$lockedBatch->batch_number} was returned to Supervisor by Manager {$user->name}. Reason: " . $validated['note'],
                    'ip_address' => $request->ip(),
                ]);

                $supervisor = User::find($lockedBatch->supervisor_id) ?: $lockedBatch->supervisor;
                if ($supervisor) {
                    try {
                        $supervisor->notify(new BatchStatusNotification(
                            $lockedBatch,
                            "[Action Required] Batch #{$lockedBatch->batch_number} - Returned by Manager",
                            "Batch #{$lockedBatch->batch_number} has been returned by Manager {$user->name} for review/correction. Reason: " . $validated['note'],
                            route('task-approval.index')
                        ));
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('Failed sending return email to supervisor: ' . $e->getMessage());
                    }
                }
            } elseif ($step === 'supervisor') {
                // Supervisor returns to Admin
                $lockedBatch->update([
                    'status' => 'returned',
                    'supervisor_id' => $user->id,
                    'supervisor_name' => $user->name,
                ]);

                \App\Models\ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'return',
                    'action_label' => 'Return Batch',
                    'target_type' => 'Batch',
                    'target_id' => $lockedBatch->id,
                    'details' => "Batch #{$lockedBatch->batch_number} was returned to Admin by Supervisor {$user->name}. Reason: " . $validated['note'],
                    'ip_address' => $request->ip(),
                ]);

                $creator = User::find($lockedBatch->created_by) ?: $lockedBatch->creator;
                if ($creator) {
                    try {
                        $creator->notify(new BatchStatusNotification(
                            $lockedBatch,
                            "[Action Required] Batch #{$lockedBatch->batch_number} - Returned for Correction",
                            "Batch #{$lockedBatch->batch_number} was returned by Supervisor {$user->name} for correction. Reason: " . $validated['note'],
                            route('batch-form.edit', $lockedBatch)
                        ));
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('Failed sending return email to creator: ' . $e->getMessage());
                    }
                }
            }
        });
        } catch (\Throwable $e) {
            return back()->with('error', 'Return failed: ' . $e->getMessage())->withInput();
        }

        $message = ($step === 'manager')
            ? 'Batch has been returned to Supervisor.'
            : 'Batch has been returned to Admin for correction.';

        return back()->with('status', $message);
    }

    private function currentStepFor(Batch $batch): string
    {
        return match ($batch->status) {
            'submitted' => 'supervisor',
            'waiting_manager' => 'manager',
            default => abort(422, 'Batch ini tidak sedang menunggu approval.'),
        };
    }

    private function authorizeAction(Batch $batch, $user, string $step): void
    {
        if (! $user) {
            abort(403);
        }

        if ($step === 'supervisor' && ($user->role !== 'Supervisor' || (int) $batch->supervisor_id !== (int) $user->id)) {
            abort(403, 'Anda tidak berhak melakukan approval pada batch ini.');
        }

        if ($step === 'manager' && ($user->role !== 'Manager' || (int) $batch->manager_id !== (int) $user->id)) {
            abort(403, 'Anda tidak berhak melakukan approval pada batch ini.');
        }
    }

    private function parseTableItems(string $hasItems, array $numbers, array $statuses): array
    {
        if ($hasItems === 'tidak') {
            return [['nomor' => 'N/A', 'status' => 'N/A']];
        }

        $items = [];
        foreach ($numbers as $idx => $nomor) {
            $nomorVal = trim((string) $nomor);
            $statusVal = trim((string) ($statuses[$idx] ?? ''));
            if ($nomorVal !== '' || $statusVal !== '') {
                $items[] = [
                    'nomor' => $nomorVal !== '' ? $nomorVal : 'N/A',
                    'status' => $statusVal !== '' ? $statusVal : 'N/A',
                ];
            }
        }

        return !empty($items) ? $items : [['nomor' => 'N/A', 'status' => 'N/A']];
    }
}

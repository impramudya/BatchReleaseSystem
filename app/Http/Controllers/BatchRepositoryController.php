<?php

namespace App\Http\Controllers;

use App\Exports\BatchRepositoryExport;
use App\Models\Batch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class BatchRepositoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['batch_number', 'product_code', 'status', 'line_code', 'date_from', 'date_to']);

        $query = Batch::query()
            ->filter($filters)
            ->with(['product', 'productionLine.parent', 'supervisor', 'manager', 'creator']);

        // Draft cuma untuk Admin & System Administrator — Supervisor/Manager belum perlu lihat batch yang belum disubmit.
        if (!in_array(optional($request->user())->role, ['Admin', 'System Administrator', 'Super Admin'], true)) {
            $query->where('status', '!=', 'draft');
        }

        $batches = $query
            ->orderByDesc('batch_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $isTableOnlyAjax = ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest' || $request->has('partial'))
            && !$request->header('X-BRP-Navigation');

        if ($isTableOnlyAjax) {
            return view('batch-repository.partials.table-content', [
                'batches' => $batches,
                'filters' => $filters,
            ]);
        }

        return view('batch-repository.index', [
            'batches' => $batches,
            'filters' => $filters,
        ]);
    }

    public function show(Batch $batch, Request $request)
    {
        if ($batch->status === 'draft' && !in_array(optional($request->user())->role, ['Admin', 'System Administrator', 'Super Admin'], true)) {
            abort(403, 'Drafts can only be viewed by an Admin.');
        }

        $batch->load([
            'product',
            'productionLine.parent',
            'supervisor',
            'manager',
            'creator',
            'approvals.user',
        ]);

        $activityLogs = \App\Models\ActivityLog::where('target_type', 'Batch')
            ->where('target_id', $batch->id)
            ->latest('id')
            ->get();

        $timeline = collect();

        if ($batch->created_at) {
            $timeline->push([
                'time' => $batch->created_at,
                'title' => 'Batch initiated by ' . $batch->creator_display_name,
                'note' => null,
                'status' => 'initiated',
            ]);
        }

        $approvalRoundMap = [];
        $currentRound = 1;
        $tempRounds = [];
        foreach ($batch->approvals as $appr) {
            if (isset($tempRounds[$currentRound][$appr->step])) {
                $currentRound++;
            } elseif ($currentRound > 1 && $appr->step === 'admin' && !empty($tempRounds[$currentRound])) {
                $currentRound++;
            }
            $tempRounds[$currentRound][$appr->step] = $appr;
            $approvalRoundMap[$appr->id] = $currentRound;
        }

        foreach ($batch->approvals as $approval) {
            if ($approval->acted_at) {
                $rNum = $approvalRoundMap[$approval->id] ?? 1;
                $roundLabel = $rNum > 1 ? ' (Round ' . $rNum . ')' : '';
                $actionText = match ($approval->status) {
                    'approved' => 'approved this batch' . $roundLabel,
                    'rejected' => 'rejected this batch' . $roundLabel,
                    'returned' => 'returned this batch' . $roundLabel,
                    default => 'reviewed this batch' . $roundLabel,
                };
                $timeline->push([
                    'time' => $approval->acted_at,
                    'title' => $approval->stepLabel() . ' ' . $actionText . ' (' . $approval->user_display_name . ')',
                    'note' => $approval->note,
                    'status' => $approval->status,
                ]);
            }
        }

        foreach ($activityLogs as $log) {
            $timeline->push([
                'time' => $log->created_at,
                'title' => $log->action_label . ' by ' . ($log->user?->name ?? 'User'),
                'note' => $log->details,
                'status' => $log->action === 'reopen' ? 'reopened' : 'info',
            ]);
        }

        if ($batch->status === 'released' && $batch->released_at) {
            $timeline->push([
                'time' => $batch->released_at,
                'title' => 'Batch officially Released',
                'note' => null,
                'status' => 'approved',
            ]);
        }

        $timelineItems = $timeline->sortBy('time')->values();

        return response()
            ->view('batch-repository.show', [
                'batch' => $batch,
                'checklistRows' => $this->checklistRowsFor($batch),
                'activityLogs' => $activityLogs,
                'timelineItems' => $timelineItems,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function exportExcel(Request $request)
    {
        $filters = $request->only(['batch_number', 'product_code', 'status', 'line_code', 'date_from', 'date_to']);
        $hideDraft = !in_array(optional($request->user())->role, ['Admin', 'System Administrator', 'Super Admin'], true);

        return Excel::download(
            new BatchRepositoryExport($filters, $hideDraft),
            'batch-repository-'.now()->format('Ymd_His').'.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $filters = $request->only(['batch_number', 'product_code', 'status', 'line_code', 'date_from', 'date_to']);

        $query = Batch::query()
            ->filter($filters)
            ->with(['product', 'supervisor', 'manager', 'creator']);

        if (!in_array(optional($request->user())->role, ['Admin', 'System Administrator', 'Super Admin'], true)) {
            $query->where('status', '!=', 'draft');
        }

        $maxPdfLimit = 500;
        $totalCount = (clone $query)->count();
        $isTruncated = $totalCount > $maxPdfLimit;

        $batches = $query->orderByDesc('batch_date')
            ->orderByDesc('id')
            ->limit($maxPdfLimit)
            ->get();

        $pdf = Pdf::loadView('batch-repository.export-pdf', [
            'batches' => $batches,
            'filters' => $filters,
            'generatedAt' => now(),
            'isTruncated' => $isTruncated,
            'totalCount' => $totalCount,
            'maxPdfLimit' => $maxPdfLimit,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('batch-repository-'.now()->format('Ymd_His').'.pdf');
    }

    public function pdf(Batch $batch, Request $request)
    {
        if ($batch->status === 'draft' && !in_array(optional($request->user())->role, ['Admin', 'System Administrator', 'Super Admin'], true)) {
            abort(403, 'Drafts can only be viewed by an Admin.');
        }

        return $this->buildBatchPdf($batch)->stream($batch->batch_number.'.pdf');
    }

    public function pdfDownload(Batch $batch, Request $request)
    {
        if ($batch->status === 'draft' && !in_array(optional($request->user())->role, ['Admin', 'System Administrator', 'Super Admin'], true)) {
            abort(403, 'Drafts can only be downloaded by an Admin.');
        }

        return $this->buildBatchPdf($batch)->download($batch->batch_number.'.pdf');
    }

    public function reopen(Request $request, Batch $batch)
    {
        $user = $request->user();
        abort_unless(
            in_array($user?->role, ['Manager', 'System Administrator', 'Super Admin'], true),
            403,
            'Only a Manager can reopen a released batch.'
        );
        abort_unless($batch->status === 'released', 422, 'Only released batches can be reopened.');

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($batch, $user, $validated, $request) {
            $batch->update([
                'status' => 'reopened',
            ]);

            \App\Models\ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'reopen',
                'action_label' => 'Reopen Batch',
                'target_type' => 'Batch',
                'target_id' => $batch->id,
                'details' => "Batch #{$batch->batch_number} reopened by Manager {$user->name} for revision by Supervisor. Reason: " . $validated['reason'],
                'ip_address' => $request->ip(),
            ]);

            $supervisor = \App\Models\User::find($batch->supervisor_id) ?: $batch->supervisor;
            if ($supervisor) {
                try {
                    $supervisor->notify(new \App\Notifications\BatchStatusNotification(
                        $batch,
                        "[Action Required] Batch #{$batch->batch_number} Reopened for Revision",
                        "Batch #{$batch->batch_number} has been reopened by Manager {$user->name} for revision. Reason: " . $validated['reason'],
                        route('batch-repository.show', $batch)
                    ));
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Notification error: ' . $e->getMessage());
                }
            }
        });

        return back()->with('status', 'Batch successfully reopened for Supervisor revision.');
    }

    /**
     * Diambil lewat query langsung (bukan relasi Eloquent) supaya tidak bergantung
     * pada model BatchEvaluationAnswer / ChecklistQuestion yang belum tersedia di sini.
     */
    private function checklistRowsFor(Batch $batch)
    {
        // 1. Jika batch sudah memiliki checklist_snapshot (terkunci permanen):
        // Selalu gunakan snapshot ini sehingga kebal dari perubahan master checklist config!
        if (! empty($batch->checklist_snapshot)) {
            return collect($batch->checklist_snapshot)->map(function ($rows) {
                return collect($rows)->map(fn ($r) => (object) $r);
            });
        }

        // 2. Jika batch berstatus submitted/waiting/released tapi belum memiliki snapshot (data lama):
        // Buatkan snapshot permanen dan simpan ke database sekarang agar langsung terkunci!
        $snapshot = $batch->generateChecklistSnapshot();
        if ($batch->status !== 'draft' && ! empty($snapshot)) {
            $batch->update(['checklist_snapshot' => $snapshot]);
        }

        return collect($snapshot)->map(function ($rows) {
            return collect($rows)->map(fn ($r) => (object) $r);
        });
    }

    private function buildBatchPdf(Batch $batch)
    {
        $batch->load(['product', 'productionLine', 'supervisor', 'manager', 'creator', 'approvals.user']);

        $lineCode = $batch->productionLine->code ?? null;

        $sopCode = $batch->sop_number ?: ($batch->productionLine?->sop_number ?: match ($lineCode) {
            'inhouse_bottling' => 'SOP-QA-G012.06L2',
            'inhouse_stripping' => 'SOP-QA-G012.06L1',
            'toll_out' => 'SOP-QA-G012.06L3',
            default => 'SOP-QA-G012.06',
        });

        $formTitle = match ($lineCode) {
            'inhouse_bottling' => 'FORM EVALUASI PELULUSAN PRODUK JADI (BOTTLING)',
            'inhouse_stripping' => 'FORM EVALUASI PELULUSAN PRODUK JADI (STRIPPING)',
            'toll_out' => 'FORM EVALUASI PELULUSAN PRODUK TOLL OUT',
            default => 'FORM EVALUASI PELULUSAN PRODUK JADI',
        };

        return Pdf::loadView('batch-repository.pdf', [
            'batch' => $batch,
            'checklistRows' => $this->checklistRowsFor($batch),
            'sopCode' => $sopCode,
            'formTitle' => $formTitle,
        ])->setPaper('a4')->setOption('isPhpEnabled', true);
    }
}

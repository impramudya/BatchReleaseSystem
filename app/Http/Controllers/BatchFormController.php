<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\BatchEvaluationAnswer;
use App\Models\ChecklistCategory;
use App\Models\ChecklistQuestion;
use App\Models\Product;
use App\Models\ProductionLine;
use App\Models\User;
use App\Notifications\BatchStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class BatchFormController extends Controller
{
    public function create(?ProductionLine $line = null)
    {
        if (request()->user() && request()->user()->role === 'Supervisor') {
            abort(403, 'Supervisor tidak memiliki akses untuk membuat batch baru.');
        }

        if (! $line) {
            $fallback = ProductionLine::leaves()->orderBy('order_no')->first();

            if (! $fallback) {
                abort(404, 'Belum ada line produksi terdaftar. Hubungi admin untuk konfigurasi awal.');
            }

            return redirect()->route('batch-form.create', $fallback);
        }

        $this->loadLineChecklistTree($line);

        $products = Product::where('status', 'active')->orderBy('name')->get(['id', 'product_code', 'name']);
        $supervisors = User::where('role', 'Supervisor')->orderBy('name')->get(['id', 'name']);
        $managers = User::where('role', 'Manager')->orderBy('name')->get(['id', 'name']);

        return view('batch-form.create', [
            'products' => $products,
            'supervisors' => $supervisors,
            'managers' => $managers,
            'line' => $line,
            'existingAnswers' => collect(),
            'existingNotes' => collect(),
        ]);
    }

    public function edit(Batch $batch, Request $request)
    {
        abort_unless(
            in_array($batch->status, ['draft', 'rejected', 'reopened', 'returned'], true),
            403,
            'Hanya batch berstatus draft, rejected, reopened, atau returned yang dapat diedit.'
        );

        $user = $request->user();
        if ($user && $user->role === 'Supervisor') {
            abort_unless(
                in_array($batch->status, ['reopened', 'rejected'], true) && (int)$batch->supervisor_id === (int)$user->id,
                403,
                'Supervisor hanya dapat mengedit batch yang ditugaskan dan sedang dibuka untuk revisi atau ditolak.'
            );
        }

        $line = ProductionLine::findOrFail($batch->production_line_id);
        $this->loadLineChecklistTree($line);
        $batch->load(['approvals']);

        $products = Product::where('status', 'active')
            ->when($batch->product_id, fn ($q) => $q->orWhere('id', $batch->product_id))
            ->orderBy('name')
            ->get(['id', 'product_code', 'name']);

        $supervisors = User::where('role', 'Supervisor')
            ->when($batch->supervisor_id, fn ($q) => $q->orWhere('id', $batch->supervisor_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        $managers = User::where('role', 'Manager')
            ->when($batch->manager_id, fn ($q) => $q->orWhere('id', $batch->manager_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('batch-form.create', [
            'products' => $products,
            'supervisors' => $supervisors,
            'managers' => $managers,
            'line' => $line,
            'batch' => $batch,
            'existingAnswers' => $batch->answers()->pluck('answer', 'checklist_question_id'),
            'existingNotes' => $batch->answers()->pluck('keterangan', 'checklist_question_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user() && $request->user()->role === 'Supervisor') {
            abort(403, 'Supervisor tidak memiliki akses untuk membuat batch baru.');
        }

        $validated = $this->validateBatchForm($request);
        $line = ProductionLine::findOrFail($validated['production_line_id']);

        if ($validated['action'] === 'submit') {
            $validationError = $this->ensureAllQuestionsAnswered($line->id, $validated['answers'] ?? []);
            if ($validationError) {
                return $validationError;
            }
        }

        $productionType = str_starts_with($line->code, 'inhouse') ? 'in_house' : 'toll_out';
        $valReport = $this->resolveValidationReport(
            $validated['batch_validasi'] ?? null,
            $validated['laporan_validasi'] ?? null,
            $validated['nomor_laporan_validasi'] ?? null
        );

        $currentUser = $request->user();
        $supervisorUser = User::find($validated['supervisor_id']);
        $managerUser = User::find($validated['manager_id']);

        $lineModel = ProductionLine::find($validated['production_line_id']);
        $snapshotSopNumber = $lineModel?->sop_number ?: match ($lineModel?->code) {
            'inhouse_bottling' => 'SOP-QA-G012.06L2',
            'inhouse_stripping' => 'SOP-QA-G012.06L1',
            'toll_out' => 'SOP-QA-G012.06L3',
            default => 'SOP-QA-G012.06',
        };

        DB::transaction(function () use ($validated, $productionType, $valReport, $currentUser, $supervisorUser, $managerUser, $snapshotSopNumber) {
            $batch = Batch::create([
                'product_id' => $validated['product_id'],
                'batch_number' => $validated['batch_number'],
                'manufacturer' => $validated['manufacturer'],
                'production_type' => $productionType,
                'production_line_id' => $validated['production_line_id'],
                'sop_number' => $snapshotSopNumber,
                'batch_date' => $validated['batch_date'],
                'supervisor_id' => $validated['supervisor_id'],
                'supervisor_name' => $supervisorUser?->name,
                'manager_id' => $validated['manager_id'],
                'manager_name' => $managerUser?->name,
                'keterangan' => $validated['keterangan'] ?? null,
                'batch_validasi' => $validated['batch_validasi'] ?? null,
                'laporan_validasi' => $valReport['laporan'],
                'nomor_laporan_validasi' => $valReport['nomor'],
                'laporan_penyimpangan' => 'tidak',
                'penyimpangan_items' => [['nomor' => 'N/A', 'status' => 'N/A']],
                'change_control' => 'tidak',
                'change_control_items' => [['nomor' => 'N/A', 'status' => 'N/A']],
                'status' => $validated['action'] === 'submit' ? 'submitted' : 'draft',
                'created_by' => $currentUser?->id,
                'creator_name' => $currentUser?->name,
            ]);

            $this->saveEvaluationAnswers($batch, $validated['answers'] ?? [], $validated['notes'] ?? []);

            if ($validated['action'] === 'submit') {
                $snapshot = $batch->generateChecklistSnapshot($validated['answers'] ?? [], $validated['notes'] ?? []);
                $batch->update(['checklist_snapshot' => $snapshot]);
                $this->syncApprovalsAndNotify($batch, $validated, $currentUser);
            }
        });

        $message = $validated['action'] === 'submit'
            ? 'Evaluation form successfully submitted for Supervisor review.'
            : 'Evaluation form successfully saved as draft.';

        return redirect()->route('dashboard')->with('status', $message);
    }

    public function update(Request $request, Batch $batch): RedirectResponse
    {
        abort_unless(
            in_array($batch->status, ['draft', 'rejected', 'reopened', 'returned'], true),
            403,
            'Hanya batch berstatus draft, rejected, reopened, atau returned yang dapat diedit.'
        );

        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'Supervisor') {
            abort_unless(
                in_array($batch->status, ['reopened', 'rejected'], true) && (int)$batch->supervisor_id === (int)$currentUser->id,
                403,
                'Supervisor hanya dapat mengedit batch yang ditugaskan dan sedang dibuka untuk revisi atau ditolak.'
            );
        }

        $validated = $this->validateBatchForm($request, $batch->id);
        $line = ProductionLine::findOrFail($validated['production_line_id']);

        if ($validated['action'] === 'submit') {
            $validationError = $this->ensureAllQuestionsAnswered($line->id, $validated['answers'] ?? []);
            if ($validationError) {
                return $validationError;
            }
        }

        $productionType = str_starts_with($line->code, 'inhouse') ? 'in_house' : 'toll_out';
        $valReport = $this->resolveValidationReport(
            $validated['batch_validasi'] ?? null,
            $validated['laporan_validasi'] ?? null,
            $validated['nomor_laporan_validasi'] ?? null
        );

        $supervisorUser = User::find($validated['supervisor_id']);
        $managerUser = User::find($validated['manager_id']);
        $isReopened = ($batch->status === 'reopened');
        $isReturned = ($batch->status === 'returned');

        $laporanPenyimpangan = $batch->laporan_penyimpangan ?? 'tidak';
        $penyimpanganItems = $batch->penyimpangan_items ?? [['nomor' => 'N/A', 'status' => 'N/A']];
        $changeControl = $batch->change_control ?? 'tidak';
        $changeControlItems = $batch->change_control_items ?? [['nomor' => 'N/A', 'status' => 'N/A']];

        if ($request->has('laporan_penyimpangan')) {
            $laporanPenyimpangan = $request->input('laporan_penyimpangan');
            $penyimpanganItems = $this->parseTableItems(
                $laporanPenyimpangan,
                (array) $request->input('penyimpangan_nomor', []),
                (array) $request->input('penyimpangan_status', [])
            );
        }

        if ($request->has('change_control')) {
            $changeControl = $request->input('change_control');
            $changeControlItems = $this->parseTableItems(
                $changeControl,
                (array) $request->input('change_control_nomor', []),
                (array) $request->input('change_control_status', [])
            );
        }

        $spvNote = filled($request->input('supervisor_note')) ? trim((string) $request->input('supervisor_note')) : null;

        DB::transaction(function () use (
            $validated,
            $productionType,
            $valReport,
            $currentUser,
            $supervisorUser,
            $managerUser,
            $batch,
            $isReopened,
            $isReturned,
            $request,
            $laporanPenyimpangan,
            $penyimpanganItems,
            $changeControl,
            $changeControlItems,
            $spvNote
        ) {
            $statusToSet = match ($validated['action']) {
                'submit' => ($isReopened ? 'released' : 'submitted'),
                default => ($isReopened ? 'reopened' : ($isReturned ? 'returned' : 'draft')),
            };

            $sopNumber = $batch->sop_number;
            if (! $sopNumber) {
                $lineModel = ProductionLine::find($validated['production_line_id']);
                $sopNumber = $lineModel?->sop_number ?: match ($lineModel?->code) {
                    'inhouse_bottling' => 'SOP-QA-G012.06L2',
                    'inhouse_stripping' => 'SOP-QA-G012.06L1',
                    'toll_out' => 'SOP-QA-G012.06L3',
                    default => 'SOP-QA-G012.06',
                };
            }

            $batch->update([
                'product_id' => $validated['product_id'],
                'batch_number' => $validated['batch_number'],
                'manufacturer' => $validated['manufacturer'],
                'production_type' => $productionType,
                'production_line_id' => $validated['production_line_id'],
                'sop_number' => $sopNumber,
                'batch_date' => $validated['batch_date'],
                'supervisor_id' => $validated['supervisor_id'],
                'supervisor_name' => $supervisorUser?->name,
                'manager_id' => $validated['manager_id'],
                'manager_name' => $managerUser?->name,
                'creator_name' => $batch->creator_name ?? $currentUser?->name,
                'keterangan' => ($isReopened && $validated['action'] === 'submit') ? $spvNote : ($validated['keterangan'] ?? $batch->keterangan ?? null),
                'batch_validasi' => $validated['batch_validasi'] ?? null,
                'laporan_validasi' => $valReport['laporan'],
                'nomor_laporan_validasi' => $valReport['nomor'],
                'laporan_penyimpangan' => $laporanPenyimpangan,
                'penyimpangan_items' => $penyimpanganItems,
                'change_control' => $changeControl,
                'change_control_items' => $changeControlItems,
                'status' => $statusToSet,
                'released_at' => $statusToSet === 'released' ? ($batch->released_at ?? now()) : $batch->released_at,
            ]);

            $this->saveEvaluationAnswers($batch, $validated['answers'] ?? [], $validated['notes'] ?? []);

            if ($validated['action'] === 'submit') {
                $snapshot = $batch->generateChecklistSnapshot($validated['answers'] ?? [], $validated['notes'] ?? []);
                $batch->update(['checklist_snapshot' => $snapshot]);

                if ($isReopened) {
                    $now = now();
                    $maxOrder = (int) ($batch->approvals()->max('order_no') ?? 3);

                    DB::table('batch_approvals')->insert([
                        [
                            'batch_id' => $batch->id,
                            'step' => 'supervisor',
                            'order_no' => $maxOrder + 1,
                            'user_id' => $currentUser?->id,
                            'user_name' => $currentUser?->name,
                            'status' => 'approved',
                            'note' => $spvNote,
                            'acted_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ],
                    ]);

                    \App\Models\ActivityLog::create([
                        'user_id' => $currentUser?->id,
                        'action' => 'revision_release',
                        'action_label' => 'Complete Revision & Release',
                        'target_type' => 'Batch',
                        'target_id' => $batch->id,
                        'details' => "Batch #{$batch->batch_number} revision completed and released by Supervisor {$currentUser?->name}.",
                        'ip_address' => $request->ip(),
                    ]);

                    if ($managerUser) {
                        try {
                            $managerUser->notify(new \App\Notifications\BatchStatusNotification(
                                $batch,
                                "Batch #{$batch->batch_number} - Revision Completed & Released",
                                "Batch #{$batch->batch_number} revision has been completed by Supervisor {$currentUser?->name} and is now Released.",
                                route('batch-repository.show', $batch->id)
                            ));
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::error('Failed sending notification to manager: ' . $e->getMessage());
                        }
                    }
                } else {
                    $this->syncApprovalsAndNotify($batch, $validated, $currentUser);
                }
            }
        });

        $message = match(true) {
            $isReopened && $validated['action'] === 'submit' => 'Revisi batch berhasil diselesaikan dan status batch kembali Released.',
            $isReopened => 'Perubahan draft revisi berhasil disimpan.',
            $isReturned && $validated['action'] === 'submit' => 'Batch berhasil disubmit kembali ke Supervisor setelah perbaikan.',
            $isReturned => 'Perubahan batch berhasil disimpan.',
            $validated['action'] === 'submit' => 'Form evaluasi berhasil disubmit ke Supervisor.',
            default => 'Perubahan draft berhasil disimpan.',
        };

        return redirect()->route('dashboard')->with('status', $message);
    }

    private function loadLineChecklistTree(ProductionLine $line): ProductionLine
    {
        return $line->load([
            'parent',
            'categories' => function ($query) {
                $query->orderBy('code')->with(['questions' => function ($q) {
                    $q->whereNull('parent_id')
                        ->where('status', 'active')
                        ->orderBy('order_no')
                        ->with(['children' => function ($c) {
                            $c->where('status', 'active')
                                ->orderBy('order_no')
                                ->with(['children' => function ($g) {
                                    $g->where('status', 'active')->orderBy('order_no');
                                }]);
                        }]);
                }]);
            },
        ]);
    }

    private function validateBatchForm(Request $request, ?int $ignoreBatchId = null): array
    {
        return $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'batch_number' => [
                'required',
                'string',
                'max:100',
                $ignoreBatchId
                    ? Rule::unique('batches', 'batch_number')->ignore($ignoreBatchId)
                    : 'unique:batches,batch_number',
            ],
            'manufacturer' => ['required', 'string', 'max:255'],
            'production_line_id' => ['required', 'exists:production_lines,id'],
            'batch_date' => ['required', 'date'],
            'supervisor_id' => ['required', 'exists:users,id'],
            'manager_id' => ['required', 'exists:users,id'],
            'keterangan' => ['nullable', 'string'],
            'batch_validasi' => [$request->input('action') === 'submit' ? 'required' : 'nullable', Rule::in(['ya', 'tidak'])],
            'laporan_validasi' => [
                Rule::requiredIf(fn () => $request->input('action') === 'submit' && $request->input('batch_validasi') === 'ya'),
                'nullable',
                Rule::in(['ada', 'tidak']),
            ],
            'nomor_laporan_validasi' => ['nullable', 'string', 'max:255'],
            'action' => ['required', Rule::in(['draft', 'submit'])],
            'answers' => ['nullable', 'array'],
            'answers.*' => [Rule::in(['C', 'NC', 'NA'])],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:65535'],
            'laporan_penyimpangan' => ['nullable', Rule::in(['ada', 'tidak'])],
            'penyimpangan_nomor' => ['nullable', 'array'],
            'penyimpangan_status' => ['nullable', 'array'],
            'change_control' => ['nullable', Rule::in(['ada', 'tidak'])],
            'change_control_nomor' => ['nullable', 'array'],
            'change_control_status' => ['nullable', 'array'],
            'supervisor_note' => ['nullable', 'string', 'max:65535'],
        ], [
            'batch_validasi.required' => 'Pilihan Batch Validasi wajib dipilih sebelum submit.',
            'laporan_validasi.required' => 'Status Laporan Validasi wajib dipilih jika Batch Validasi bernilai Ya.',
        ]);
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

        return ! empty($items) ? $items : [['nomor' => 'N/A', 'status' => 'N/A']];
    }

    private function getActiveCheckableQuestionIds(int $lineId): Collection
    {
        $categoryIds = ChecklistCategory::where('production_line_id', $lineId)->pluck('id');

        return ChecklistQuestion::query()
            ->whereIn('checklist_category_id', $categoryIds)
            ->where('status', 'active')
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('parent_id')
                        ->whereIn('parent_id', function ($p) {
                            $p->select('id')->from('checklist_questions')->whereNull('parent_id');
                        });
                })
                ->orWhere(function ($sub) {
                    $sub->whereNull('parent_id')
                        ->whereNotIn('id', function ($c) {
                            $c->select('parent_id')->from('checklist_questions')->whereNotNull('parent_id');
                        });
                });
            })
            ->pluck('id');
    }

    private function ensureAllQuestionsAnswered(int $lineId, array $answers): ?RedirectResponse
    {
        $activeCheckableQuestionIds = $this->getActiveCheckableQuestionIds($lineId);
        $answered = collect($answers)
            ->filter(fn ($val) => in_array($val, ['C', 'NC', 'NA'], true))
            ->keys()
            ->map(fn ($id) => (int) $id);

        if ($activeCheckableQuestionIds->diff($answered)->isNotEmpty()) {
            return back()
                ->withInput()
                ->withErrors(['answers' => 'Semua pertanyaan checklist untuk line ini wajib dijawab sebelum submit.']);
        }

        return null;
    }

    private function resolveValidationReport(?string $batchValidasi, ?string $laporanValidasi, ?string $nomorLaporan): array
    {
        if ($batchValidasi === 'tidak') {
            return ['laporan' => 'tidak', 'nomor' => 'N/A'];
        }

        if ($batchValidasi === 'ya') {
            return ['laporan' => $laporanValidasi, 'nomor' => $nomorLaporan];
        }

        return ['laporan' => null, 'nomor' => null];
    }

    private function saveEvaluationAnswers(Batch $batch, array $answers, array $notes): void
    {
        $batch->answers()->delete();

        $allQuestionIds = collect(array_keys($answers))
            ->merge(array_keys($notes))
            ->unique();

        foreach ($allQuestionIds as $questionId) {
            $ans = $answers[$questionId] ?? null;
            $note = isset($notes[$questionId]) && trim((string) $notes[$questionId]) !== ''
                ? trim((string) $notes[$questionId])
                : null;

            if ($ans !== null || $note !== null) {
                BatchEvaluationAnswer::create([
                    'batch_id' => $batch->id,
                    'checklist_question_id' => $questionId,
                    'answer' => $ans,
                    'keterangan' => $note,
                ]);
            }
        }
    }

    private function syncApprovalsAndNotify(Batch $batch, array $validated, ?User $currentUser): void
    {
        $now = now();
        $currentUserName = $currentUser?->name;
        $supervisorUser = User::find($validated['supervisor_id']);
        $managerUser = User::find($validated['manager_id']);

        $hasReturned = $batch->approvals()->where('status', 'returned')->exists();

        if ($batch->approvals()->doesntExist()) {
            DB::table('batch_approvals')->insert([
                [
                    'batch_id' => $batch->id,
                    'step' => 'admin',
                    'order_no' => 1,
                    'user_id' => $currentUser?->id,
                    'user_name' => $currentUserName,
                    'status' => 'approved',
                    'note' => null,
                    'acted_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'batch_id' => $batch->id,
                    'step' => 'supervisor',
                    'order_no' => 2,
                    'user_id' => $validated['supervisor_id'],
                    'user_name' => $supervisorUser?->name,
                    'status' => 'pending',
                    'note' => null,
                    'acted_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'batch_id' => $batch->id,
                    'step' => 'manager',
                    'order_no' => 3,
                    'user_id' => $validated['manager_id'],
                    'user_name' => $managerUser?->name,
                    'status' => 'pending',
                    'note' => null,
                    'acted_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        } elseif ($hasReturned) {
            $maxOrder = (int) ($batch->approvals()->max('order_no') ?? 3);

            DB::table('batch_approvals')->insert([
                [
                    'batch_id' => $batch->id,
                    'step' => 'admin',
                    'order_no' => $maxOrder + 1,
                    'user_id' => $currentUser?->id,
                    'user_name' => $currentUserName,
                    'status' => 'approved',
                    'note' => 'Resubmitted after correction',
                    'acted_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'batch_id' => $batch->id,
                    'step' => 'supervisor',
                    'order_no' => $maxOrder + 2,
                    'user_id' => $validated['supervisor_id'],
                    'user_name' => $supervisorUser?->name,
                    'status' => 'pending',
                    'note' => null,
                    'acted_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'batch_id' => $batch->id,
                    'step' => 'manager',
                    'order_no' => $maxOrder + 3,
                    'user_id' => $validated['manager_id'],
                    'user_name' => $managerUser?->name,
                    'status' => 'pending',
                    'note' => null,
                    'acted_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            \App\Models\ActivityLog::create([
                'user_id' => $currentUser?->id,
                'action' => 'resubmit',
                'action_label' => 'Resubmit Batch',
                'target_type' => 'Batch',
                'target_id' => $batch->id,
                'details' => "Batch #{$batch->batch_number} resubmitted by {$currentUserName} after correction.",
                'ip_address' => request()->ip(),
            ]);
        } else {
            DB::table('batch_approvals')->where('batch_id', $batch->id)->where('step', 'admin')->update([
                'user_id' => $currentUser?->id,
                'user_name' => $currentUserName,
                'status' => 'approved',
                'note' => null,
                'acted_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('batch_approvals')->where('batch_id', $batch->id)->where('step', 'supervisor')->update([
                'user_id' => $validated['supervisor_id'],
                'user_name' => $supervisorUser?->name,
                'status' => 'pending',
                'note' => null,
                'acted_at' => null,
                'updated_at' => $now,
            ]);

            DB::table('batch_approvals')->where('batch_id', $batch->id)->where('step', 'manager')->update([
                'user_id' => $validated['manager_id'],
                'user_name' => $managerUser?->name,
                'status' => 'pending',
                'note' => null,
                'acted_at' => null,
                'updated_at' => $now,
            ]);
        }

        if ($supervisorUser) {
            try {
                $supervisorUser->notify(new BatchStatusNotification(
                    $batch,
                    "[Action Required] Batch #{$batch->batch_number} - Approval Required",
                    "A batch release form (#{$batch->batch_number}) has been submitted by " . ($currentUserName ?? 'Admin') . " and is awaiting your review and approval.",
                    route('task-approval.index')
                ));
            } catch (\Throwable $e) {
                Log::error('Failed sending email to supervisor: ' . $e->getMessage());
            }
        }
    }
}

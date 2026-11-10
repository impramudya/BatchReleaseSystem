<?php

namespace App\Http\Controllers;

use App\Exports\AuditTrailExport;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\BatchApproval;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class AuditTrailController extends Controller
{
    public function index(Request $request)
    {
        $logs = $this->buildLogs($request);

        $perPage = 20;
        $currentPage = $request->input('page', 1);
        $paged = $logs->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $paged,
            $logs->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $isTableOnlyAjax = ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest' || $request->has('partial'))
            && !$request->header('X-BRP-Navigation');

        if ($isTableOnlyAjax) {
            return view('audit-trail.partials.table-content', [
                'logs' => $paginator,
            ]);
        }

        return view('audit-trail.index', [
            'logs' => $paginator,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'filters' => $this->filters($request),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $logs = $this->buildLogs($request);

        return Excel::download(
            new AuditTrailExport($logs),
            'audit-trail-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $maxPdfLimit = 1500;
        $allLogs = $this->buildLogs($request);
        $totalCount = $allLogs->count();
        $isTruncated = $totalCount > $maxPdfLimit;
        $logs = $allLogs->take($maxPdfLimit);
        $filters = $this->filters($request);

        $pdf = Pdf::loadView('audit-trail.pdf', compact('logs', 'filters', 'isTruncated', 'totalCount', 'maxPdfLimit'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('audit-trail-' . now()->format('Ymd-His') . '.pdf');
    }

    private function filters(Request $request): array
    {
        return [
            'dateFrom' => $request->input('date_from'),
            'dateTo' => $request->input('date_to'),
            'userId' => $request->input('user_id'),
            'action' => $request->input('action'),
        ];
    }

    private function applyLogFilters($query, array $filters, string $dateCol = 'created_at', string $userCol = 'user_id', int $limit = 1000)
    {
        $hasDateFilter = !empty($filters['dateFrom']) || !empty($filters['dateTo']);

        $query->when($filters['dateFrom'], fn($q) => $q->whereDate($dateCol, '>=', $filters['dateFrom']))
            ->when($filters['dateTo'], fn($q) => $q->whereDate($dateCol, '<=', $filters['dateTo']))
            ->when($filters['userId'], fn($q) => $q->where($userCol, $filters['userId']));

        if (!$hasDateFilter && empty($filters['userId'])) {
            $query->latest($dateCol)->limit(500);
        } else {
            $query->latest($dateCol)->limit($limit);
        }

        return $query;
    }

    private function buildLogs(Request $request): Collection
    {
        $f = $this->filters($request);
        $actionFilter = $f['action'];

        $shouldQueryBatches = empty($actionFilter) || $actionFilter === 'create';
        $shouldQueryApprovals = empty($actionFilter) || in_array($actionFilter, ['approved', 'rejected', 'returned'], true);
        $shouldQueryLogins = empty($actionFilter) || in_array($actionFilter, ['login', 'logout'], true);
        $shouldQueryActivities = empty($actionFilter) || !in_array($actionFilter, ['create', 'approved', 'rejected', 'returned', 'login', 'logout'], true) || in_array($actionFilter, ['login', 'logout'], true);

        $batches = collect();
        if ($shouldQueryBatches) {
            $batchQuery = Batch::query()
                ->select(['id', 'batch_number', 'created_by', 'created_at'])
                ->with(['creator:id,name']);

            $this->applyLogFilters($batchQuery, $f, 'created_at', 'created_by');

            $batches = $batchQuery->get()->map(function ($batch) {
                return [
                    'time' => $batch->created_at,
                    'user' => $batch->creator?->name ?? '-',
                    'action' => 'create',
                    'action_label' => 'Create Form',
                    'detail' => $batch->batch_number ?: ('#' . $batch->id),
                ];
            });
        }

        $approvals = collect();
        if ($shouldQueryApprovals) {
            $approvalQuery = BatchApproval::query()
                ->select(['id', 'batch_id', 'user_id', 'status', 'step', 'note', 'acted_at'])
                ->with(['user:id,name', 'batch:id,batch_number'])
                ->whereNotNull('acted_at')
                ->where('step', '!=', 'admin')
                ->when($actionFilter, fn($q) => $q->where('status', $actionFilter));

            $this->applyLogFilters($approvalQuery, $f, 'acted_at', 'user_id');

            $approvals = $approvalQuery->get()->map(function ($approval) {
                $batch = $approval->batch;
                $batchNum = $batch?->batch_number ?? ('#' . $approval->batch_id);
                $detail = $batchNum . ($approval->note ? ' - Remarks: ' . $approval->note : '');

                return [
                    'time' => $approval->acted_at,
                    'user' => $approval->user?->name ?? '-',
                    'action' => $approval->status,
                    'action_label' => ucfirst($approval->status) . ' (' . $approval->stepLabel() . ')',
                    'detail' => $detail,
                ];
            });
        }

        $logins = collect();
        if ($shouldQueryLogins) {
            $loginQuery = LoginLog::query()
                ->select(['id', 'user_id', 'action', 'ip_address', 'created_at'])
                ->with('user:id,name')
                ->when($actionFilter, fn($q) => $q->where('action', $actionFilter));

            $this->applyLogFilters($loginQuery, $f, 'created_at', 'user_id');

            $logins = $loginQuery->get()->map(function ($log) {
                return [
                    'time' => $log->created_at,
                    'user' => $log->user?->name ?? '-',
                    'action' => $log->action,
                    'action_label' => ucfirst($log->action),
                    'detail' => $log->ip_address ?? '-',
                ];
            });
        }

        $activities = collect();
        if ($shouldQueryActivities) {
            $actQuery = ActivityLog::query()
                ->select(['id', 'user_id', 'action', 'action_label', 'details', 'created_at'])
                ->with('user:id,name')
                ->when($actionFilter, fn($q) => $q->where('action', $actionFilter));

            $this->applyLogFilters($actQuery, $f, 'created_at', 'user_id');

            $activities = $actQuery->get()->map(function ($act) {
                return [
                    'time' => $act->created_at,
                    'user' => $act->user?->name ?? 'System',
                    'action' => $act->action,
                    'action_label' => $act->action_label,
                    'detail' => $act->details,
                ];
            });
        }

        return (new Collection())
            ->concat($batches)
            ->concat($approvals)
            ->concat($logins)
            ->concat($activities)
            ->sortByDesc('time')
            ->values();
    }
}

@extends('layouts.app')

@section('title', 'Batch Details — ' . $batch->batch_number)
@section('page-title', 'Form Details — ' . $batch->batch_number)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/batch-form.css') }}?v={{ filemtime(public_path('css/batch-form.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/batch-repository.css') }}?v={{ filemtime(public_path('css/batch-repository.css')) }}">
@endpush

@section('content')

    <nav class="bfm-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span>&rsaquo;</span>
        <a href="{{ route('batch-repository.index') }}">Batch Repository</a>
        <span>&rsaquo;</span>
        <span>{{ $batch->batch_number }}</span>
    </nav>

    <div class="brp-detail-header">
        <div>
            <h2>{{ $batch->batch_number }} &mdash; {{ $batch->product->name ?? '-' }}</h2>
            <p>{{ $batch->manufacturer }} &middot; {{ $batch->batch_date?->format('d M Y') }}</p>
        </div>
        <div class="brp-detail-header-actions">
            <span class="{{ $batch->statusBadgeClass() }}">{{ $batch->statusLabel() }}</span>
            @if (in_array($batch->status, ['draft', 'rejected', 'returned'], true) && in_array(optional(auth()->user())->role, ['Admin', 'System Administrator', 'Super Admin'], true))
                <a href="{{ route('batch-form.edit', $batch) }}" class="brp-btn-outline" style="border-color: #23522C; color: #23522C;">
                    {{ in_array($batch->status, ['rejected', 'returned'], true) ? 'Edit & Resubmit' : 'Edit Draft' }}
                </a>
            @endif
            @if ($batch->status === 'reopened' && (optional(auth()->user())->role === 'Supervisor' || in_array(optional(auth()->user())->role, ['Admin', 'System Administrator', 'Super Admin'], true)))
                <a href="{{ route('batch-form.edit', $batch) }}" class="brp-btn-outline" style="border-color: #d97706; color: #d97706; font-weight: 600;">
                    Edit Revision
                </a>
            @endif
            @if ($batch->status === 'waiting_manager' && (optional(auth()->user())->role === 'Manager' || in_array(optional(auth()->user())->role, ['Admin', 'System Administrator', 'Super Admin'], true)) && ($batch->manager_id == auth()->id() || in_array(optional(auth()->user())->role, ['Admin', 'System Administrator', 'Super Admin'], true)))
                <form action="{{ route('task-approval.approve', $batch) }}" method="POST" style="display:inline;" onsubmit="return confirm('Approve and officially release this batch?');">
                    @csrf
                    <button type="submit" class="brp-btn-primary" style="cursor: pointer; background: #23522C; border-color: #23522C;">
                        Approve & Release
                    </button>
                </form>
            @endif
            @if ($batch->status === 'released' && in_array(optional(auth()->user())->role, ['Manager', 'System Administrator', 'Super Admin'], true))
                <button type="button" class="brp-btn-outline" id="btn-open-reopen-modal" onclick="var m=document.getElementById('modal-reopen-batch'); if(m) m.style.display='flex';" style="border-color: #d97706; color: #d97706; font-weight: 600; cursor: pointer;">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" style="width:14px;height:14px;display:inline-block;vertical-align:middle;margin-right:4px;">
                        <path d="M4 10a6 6 0 1 1 1.76 4.24L3 17m0-4.5h4.5M3 17V12.5"/>
                    </svg>
                    Reopen for Revision
                </button>
            @endif
            <a href="{{ route('batch-repository.pdf', $batch) }}" target="_blank" class="brp-btn-outline">View PDF</a>
            <a href="{{ route('batch-repository.pdf-download', $batch) }}" class="brp-btn-primary">Download PDF</a>
        </div>
    </div>

    <div class="brp-card">
        <div class="brp-tabs" data-tabs>
            <button type="button" class="brp-tab active" data-tab-btn="form-evaluasi">Evaluation Form</button>
            <button type="button" class="brp-tab" data-tab-btn="history-approval">Approval History</button>
            <button type="button" class="brp-tab" data-tab-btn="audit-trail">Audit Trail</button>
        </div>

        <div class="brp-info-row">
            <div>
                <span class="brp-info-label">Product Code</span>
                <span class="brp-info-value">{{ $batch->product->product_code ?? '-' }}</span>
            </div>
            <div>
                <span class="brp-info-label">Product Name</span>
                <span class="brp-info-value">{{ $batch->product->name ?? '-' }}</span>
            </div>
            <div>
                <span class="brp-info-label">Batch Number</span>
                <span class="brp-info-value">{{ $batch->batch_number }}</span>
            </div>
            <div>
                <span class="brp-info-label">Manufacturer</span>
                <span class="brp-info-value">{{ $batch->manufacturer }}</span>
            </div>
        </div>

        {{-- ============ TAB: EVALUATION FORM ============ --}}
        <div class="brp-tab-panel active" data-tab-panel="form-evaluasi">
            @forelse ($checklistRows as $categoryCode => $rows)
                <div class="bfm-category-bar">
                    <span class="bfm-category-code">{{ $categoryCode }}</span>
                    {{ $rows->first()->category_name }}
                </div>
                @foreach ($rows as $row)
                    @php
                        $depth = $row->depth ?? 0;
                        $hasCheckmark = !empty($row->is_checkable);
                        $indent = $depth === 2 ? 'padding-left: 2.5rem;' : ($depth === 1 ? 'padding-left: 1.25rem;' : '');
                    @endphp
                    <div class="bfm-question-row {{ $depth > 0 ? 'bfm-question-row-sub' : '' }}" style="{{ $indent }}">
                        <span class="bfm-question-no">{{ $row->parent_no ?? '' }}</span>
                        <div class="bfm-question-content">
                            <span class="bfm-question-text" style="{{ $depth === 0 ? 'font-weight: 600;' : '' }}">
                                {{ $row->question }}
                            </span>
                            @if (!empty($row->details))
                                <div class="bfm-question-details" style="margin-top: 0.35rem; padding-left: 0.8rem; font-size: 0.82rem; color: var(--text-secondary); line-height: 1.45;">
                                    {!! nl2br(e($row->details)) !!}
                                </div>
                            @endif
                            @if ($hasCheckmark && !empty($row->keterangan))
                                <div class="brp-question-keterangan">
                                    <span class="brp-keterangan-label">Remarks:</span> {{ $row->keterangan }}
                                </div>
                            @endif
                        </div>
                        @if ($hasCheckmark)
                            <span class="brp-answer-pill brp-answer-{{ strtolower($row->answer ?? 'na') }}">{{ $row->answer ?? '—' }}</span>
                        @endif
                    </div>
                @endforeach
            @empty
                <p class="bfm-empty">No checklist answers recorded for this batch (still in draft).</p>
            @endforelse

            {{-- Batch Validasi --}}
            @php
                $lastCatKey = $checklistRows->keys()->filter()->last() ?? $batch->productionLine?->categories?->sortBy('code')->last()?->code;
                $baseCharCode = ($lastCatKey && ctype_alpha(trim($lastCatKey)[0]))
                    ? ord(strtoupper(trim($lastCatKey)[0]))
                    : ord('A') - 1;

                $validasiPointCode = chr($baseCharCode + 1);
                $penyimpanganPointCode = chr($baseCharCode + 2);
                $changeControlPointCode = chr($baseCharCode + 3);
            @endphp
            {{-- Point: Batch Validasi --}}
            <div class="bfm-category-bar" style="margin-top: 1.5rem;">
                <span class="bfm-category-code">{{ $validasiPointCode }}</span>
                Validation Batch
            </div>
            <div style="background: var(--surface); border: 1px solid var(--border); border-top: none; padding: 1.1rem 1.4rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.6rem;">
                    <span style="font-weight: 600; color: var(--text-primary); font-size: 0.9rem;">Validation Batch</span>
                    <span class="brp-answer-pill {{ ($batch->batch_validasi ?? '') === 'ya' ? 'brp-answer-c' : 'brp-answer-na' }}">
                        {{ strtoupper(($batch->batch_validasi ?? '') === 'ya' ? 'YES' : (($batch->batch_validasi ?? '') === 'tidak' ? 'NO' : ($batch->batch_validasi ?? '—'))) }}
                    </span>
                </div>
                @php
                    $lapVal = ($batch->batch_validasi === 'tidak') ? 'No' : (($batch->laporan_validasi ?? '') === 'ada' ? 'Yes' : (($batch->laporan_validasi ?? '') === 'tidak' ? 'No' : ($batch->laporan_validasi ?? null)));
                    $noLapVal = ($batch->batch_validasi === 'tidak') ? 'N/A' : ($batch->nomor_laporan_validasi ?? null);
                @endphp
                @if ($lapVal !== null)
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0; border-top: 1px dashed var(--border); font-size: 0.88rem;">
                        <span style="color: var(--text-secondary);">Validation Report:</span>
                        <span style="font-weight: 600; color: var(--text-primary);">{{ ucfirst($lapVal) }}</span>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0 0 0; border-top: 1px dashed var(--border); font-size: 0.88rem;">
                        <span style="color: var(--text-secondary);">Report Number:</span>
                        <span style="font-weight: 600; color: var(--text-primary);">{{ $noLapVal ?: '-' }}</span>
                    </div>
                @endif
            </div>

            {{-- Point: Laporan Penyimpangan --}}
            @php
                $penyimpanganVal = ($batch->laporan_penyimpangan === 'ada') ? 'YES' : 'NO';
                $changeControlVal = ($batch->change_control === 'ada') ? 'YES' : 'NO';
            @endphp
            <div class="bfm-category-bar" style="margin-top: 1.5rem;">
                <span class="bfm-category-code">{{ $penyimpanganPointCode }}</span>
                Deviation Report
            </div>
            <div style="background: var(--surface); border: 1px solid var(--border); border-top: none; padding: 1.1rem 1.4rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.6rem;">
                    <span style="font-weight: 600; color: var(--text-primary); font-size: 0.9rem;">Deviation Report</span>
                    <span class="brp-answer-pill {{ $penyimpanganVal === 'YES' ? 'brp-answer-c' : 'brp-answer-na' }}">
                        {{ $penyimpanganVal }}
                    </span>
                </div>
                <div style="margin-top: 0.8rem; border-top: 1px dashed var(--border); padding-top: 0.8rem;">
                    <table class="brp-table" style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th style="width: 50%;">Deviation No.</th>
                                <th style="width: 50%;">Deviation Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($batch->penyimpangan_items ?? [] as $item)
                                <tr>
                                    <td>{{ $item['nomor'] ?? 'N/A' }}</td>
                                    <td>{{ $item['status'] ?? 'N/A' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td>N/A</td>
                                    <td>N/A</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Point: Change Control --}}
            <div class="bfm-category-bar" style="margin-top: 1.5rem;">
                <span class="bfm-category-code">{{ $changeControlPointCode }}</span>
                Change Control
            </div>
            <div style="background: var(--surface); border: 1px solid var(--border); border-top: none; padding: 1.1rem 1.4rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.6rem;">
                    <span style="font-weight: 600; color: var(--text-primary); font-size: 0.9rem;">Change Control</span>
                    <span class="brp-answer-pill {{ $changeControlVal === 'YES' ? 'brp-answer-c' : 'brp-answer-na' }}">
                        {{ $changeControlVal }}
                    </span>
                </div>
                <div style="margin-top: 0.8rem; border-top: 1px dashed var(--border); padding-top: 0.8rem;">
                    <table class="brp-table" style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th style="width: 50%;">FUP No.</th>
                                <th style="width: 50%;">FUP Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($batch->change_control_items ?? [] as $item)
                                <tr>
                                    <td>{{ $item['nomor'] ?? 'N/A' }}</td>
                                    <td>{{ $item['status'] ?? 'N/A' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td>N/A</td>
                                    <td>N/A</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ============ TAB: APPROVAL HISTORY ============ --}}
        <div class="brp-tab-panel" data-tab-panel="history-approval">
            @if ($batch->approvals->isEmpty())
                <p class="bfm-empty">This batch is currently in draft and has not entered the approval workflow.</p>
            @else
                @php
                    $rounds = [];
                    $currentRound = 1;
                    foreach ($batch->approvals as $appr) {
                        if (isset($rounds[$currentRound][$appr->step])) {
                            $currentRound++;
                        } elseif ($currentRound > 1 && $appr->step === 'admin' && !empty($rounds[$currentRound])) {
                            $currentRound++;
                        }
                        $rounds[$currentRound][$appr->step] = $appr;
                    }
                @endphp

                <div class="brp-approval-history-wrap">
                    @foreach ($rounds as $r => $steps)
                        <div class="brp-approval-round-block">
                            <div class="brp-approval-round-header">
                                <span class="brp-round-title">
                                    @if ($r === 1)
                                        Initial Approval
                                    @else
                                        Re-Approval (Round {{ $r }})
                                    @endif
                                </span>
                            </div>

                            <div class="brp-approval-cards">
                                {{-- 1. ADMIN / QA --}}
                                @if (isset($steps['admin']))
                                    @php $approval = $steps['admin']; @endphp
                                    <div class="brp-approval-card">
                                        <span class="brp-approval-role">ADMIN / QA</span>
                                        <p class="brp-approval-name">{{ $approval->user_display_name ?? '—' }}</p>
                                        <p class="brp-approval-time">
                                            {{ $approval->acted_at?->format('d M Y, H:i') ?? '— Pending —' }}
                                        </p>
                                        <span class="brp-approval-badge brp-approval-{{ $approval->status }}">
                                            @if ($approval->status === 'approved') Approved
                                            @elseif ($approval->status === 'rejected') Rejected
                                            @elseif ($approval->status === 'returned') Returned
                                            @else Waiting
                                            @endif
                                        </span>
                                        @if ($approval->note)
                                            <div class="brp-approval-note">
                                                <strong>Remarks by Admin</strong>
                                                <p>{{ $approval->note }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div class="brp-approval-card brp-approval-empty-step">
                                        <div>
                                            <span class="brp-approval-role">ADMIN / QA</span>
                                            <p class="brp-approval-name" style="color: var(--text-muted); font-weight: 400; font-style: italic; margin-top: 0.3rem;">Not required for revision</p>
                                        </div>
                                        <span class="brp-approval-badge" style="background: transparent !important; color: var(--text-muted) !important; border: 1px dashed var(--border) !important; width: fit-content;">N/A</span>
                                    </div>
                                @endif

                                {{-- 2. SUPERVISOR --}}
                                @if (isset($steps['supervisor']))
                                    @php $approval = $steps['supervisor']; @endphp
                                    <div class="brp-approval-card">
                                        <span class="brp-approval-role">SUPERVISOR</span>
                                        <p class="brp-approval-name">{{ $approval->user_display_name ?? '—' }}</p>
                                        <p class="brp-approval-time">
                                            {{ $approval->acted_at?->format('d M Y, H:i') ?? '— Pending —' }}
                                        </p>
                                        <span class="brp-approval-badge brp-approval-{{ $approval->status }}">
                                            @if ($approval->status === 'approved') Approved
                                            @elseif ($approval->status === 'rejected') Rejected
                                            @elseif ($approval->status === 'returned') Returned
                                            @else Waiting
                                            @endif
                                        </span>
                                        @if ($approval->note)
                                            <div class="brp-approval-note">
                                                <strong>Remarks by Supervisor</strong>
                                                <p>{{ $approval->note }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                {{-- 3. MANAGER --}}
                                @if (isset($steps['manager']))
                                    @php $approval = $steps['manager']; @endphp
                                    <div class="brp-approval-card">
                                        <span class="brp-approval-role">MANAGER</span>
                                        <p class="brp-approval-name">{{ $approval->user_display_name ?? '—' }}</p>
                                        <p class="brp-approval-time">
                                            {{ $approval->acted_at?->format('d M Y, H:i') ?? '— Pending —' }}
                                        </p>
                                        <span class="brp-approval-badge brp-approval-{{ $approval->status }}">
                                            @if ($approval->status === 'approved') Approved
                                            @elseif ($approval->status === 'rejected') Rejected
                                            @elseif ($approval->status === 'returned') Returned
                                            @else Waiting
                                            @endif
                                        </span>
                                        @if ($approval->note)
                                            <div class="brp-approval-note">
                                                <strong>Remarks by Manager</strong>
                                                <p>{{ $approval->note }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ============ TAB: AUDIT TRAIL ============ --}}
        <div class="brp-tab-panel" data-tab-panel="audit-trail">
            <ul class="brp-timeline">
                @forelse ($timelineItems ?? [] as $item)
                    <li>
                        <span class="brp-timeline-dot brp-timeline-{{ $item['status'] }}"></span>
                        <div>
                            <p class="brp-timeline-title">{{ $item['title'] }}</p>
                            <p class="brp-timeline-time">{{ $item['time'] ? \Carbon\Carbon::parse($item['time'])->format('d M Y, H:i') : '—' }}</p>
                            @if (!empty($item['note']))
                                <p class="brp-timeline-note">{{ $item['note'] }}</p>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="bfm-empty">No audit trail records yet.</li>
                @endforelse
            </ul>
        </div>
    </div>

    @if ($batch->status === 'released' && in_array(optional(auth()->user())->role, ['Manager', 'System Administrator', 'Super Admin'], true))
        <div id="modal-reopen-batch" class="tap-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.45); z-index: 999; align-items: center; justify-content: center;">
            <div class="tap-modal" style="background: var(--surface); border: 1px solid var(--border); border-radius: 8px; width: 100%; max-width: 480px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); overflow: hidden;">
                <div class="tap-modal-header" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.4rem; border-bottom: 1px solid var(--border);">
                    <h3 style="margin: 0; font-size: 1rem; font-weight: 600; color: var(--text-primary);">Reopen Batch for Revision</h3>
                    <button type="button" id="btn-close-reopen-modal" onclick="var m=document.getElementById('modal-reopen-batch'); if(m) m.style.display='none';" style="background: none; border: none; font-size: 1.4rem; color: var(--text-secondary); cursor: pointer;">&times;</button>
                </div>
                <form action="{{ route('batch-repository.reopen', $batch) }}" method="POST">
                    @csrf
                    <div style="padding: 1.2rem 1.4rem;">
                        <p style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 0; margin-bottom: 1rem; line-height: 1.5;">
                            You are reopening released batch <strong>#{{ $batch->batch_number }}</strong>. Supervisor will be able to edit this evaluation checklist and resubmit it for your re-approval.
                        </p>
                        <div class="bfm-field">
                            <label for="reopen_reason" style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:0.35rem; color: var(--text-primary);">
                                Reason for Reopening <span style="color: #dc2626;">*</span>
                            </label>
                            <textarea id="reopen_reason" name="reason" rows="3" required placeholder="Specify what needs to be revised..."
                                style="width: 100%; box-sizing: border-box; padding: 0.6rem; font-family: inherit; font-size: 0.85rem; border: 1px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text-primary);"></textarea>
                        </div>
                    </div>
                    <div style="padding: 0.9rem 1.4rem; background: var(--bg-main); border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 0.6rem;">
                        <button type="button" id="btn-cancel-reopen-modal" onclick="var m=document.getElementById('modal-reopen-batch'); if(m) m.style.display='none';" class="brp-btn-outline" style="cursor: pointer;">Cancel</button>
                        <button type="submit" class="brp-btn-primary" style="background: #d97706; border-color: #d97706; cursor: pointer;">Confirm Reopen</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

@endsection

@push('scripts')
    <script src="{{ asset('js/batch-repository.js') }}" defer></script>
    <script>
        (function () {
            function initReopenModal() {
                const modal = document.getElementById('modal-reopen-batch');
                const openBtn = document.getElementById('btn-open-reopen-modal');
                const closeBtn = document.getElementById('btn-close-reopen-modal');
                const cancelBtn = document.getElementById('btn-cancel-reopen-modal');

                if (openBtn && modal) {
                    openBtn.onclick = function () {
                        modal.style.display = 'flex';
                    };
                }
                function closeModal() {
                    if (modal) modal.style.display = 'none';
                }
                if (closeBtn) closeBtn.onclick = closeModal;
                if (cancelBtn) cancelBtn.onclick = closeModal;
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initReopenModal);
            } else {
                initReopenModal();
            }

            // Invalidate bfcache so Back/Forward browser navigation always reloads fresh state
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    window.location.reload();
                }
            });
        })();
    </script>
@endpush

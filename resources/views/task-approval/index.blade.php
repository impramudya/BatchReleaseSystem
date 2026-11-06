@extends('layouts.app')

@section('title', 'Task Approval')
@section('page-title', 'Task Approval')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/batch-repository.css') }}?v={{ filemtime(public_path('css/batch-repository.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/task-approval.css') }}?v={{ filemtime(public_path('css/task-approval.css')) }}">
@endpush

@section('content')

    @if (session('status') || session('error'))
        <div id="tap-toast-popup" class="tap-toast-popup {{ session('error') ? 'is-error' : 'is-success' }}" role="alert">
            <div class="tap-toast-icon">
                @if (session('error'))
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20" style="width:20px;height:20px;flex-shrink:0;">
                        <circle cx="10" cy="10" r="8"></circle>
                        <line x1="10" y1="6" x2="10" y2="10"></line>
                        <line x1="10" y1="14" x2="10.01" y2="14"></line>
                    </svg>
                @else
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.5" width="20" height="20" style="width:20px;height:20px;flex-shrink:0;">
                        <path d="M4 10.5l4 4 8-9"></path>
                    </svg>
                @endif
            </div>
            <div class="tap-toast-content">
                <span class="tap-toast-title">{{ session('error') ? 'Action Notice' : 'Success' }}</span>
                <span class="tap-toast-message">{{ session('status') ?? session('error') }}</span>
            </div>
            <button type="button" class="tap-toast-close" id="tap-toast-close" aria-label="Close" onclick="this.closest('.tap-toast-popup').remove();">&times;</button>
        </div>
        <script>
            setTimeout(function() {
                var toast = document.getElementById('tap-toast-popup');
                if (toast) {
                    toast.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(-12px)';
                    setTimeout(function() { toast.remove(); }, 350);
                }
            }, 4500);
        </script>
    @endif

    <div class="tap-stats">
        <div class="tap-stat-card">
            <span class="tap-stat-label">Pending Review</span>
            <span class="tap-stat-value">{{ $pendingBatches->count() }}</span>
            <span class="tap-stat-sub">Tasks today</span>
        </div>
        <div class="tap-stat-card tap-stat-approved">
            <span class="tap-stat-label">Approved</span>
            <span class="tap-stat-value">{{ $approvedCount }}</span>
        </div>
        <div class="tap-stat-card tap-stat-rejected">
            <span class="tap-stat-label">Rejected</span>
            <span class="tap-stat-value">{{ $rejectedCount }}</span>
        </div>
    </div>

    <div class="brp-card">
        <div class="brp-card-header">
            <h3>{{ $canAct ? 'My Approval Tasks' : 'Batches Awaiting Approval (Admin Monitoring)' }}</h3>
        </div>

        <div class="brp-table-wrap">
            <table class="brp-table">
                <thead>
                    <tr>
                        <th>Batch No</th>
                        <th>Line</th>
                        <th>Product</th>
                        <th>Submitted By</th>
                        <th>Submitted At</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pendingBatches as $batch)
                        <tr>
                            <td class="brp-cell-strong">{{ $batch->batch_number }}</td>
                            <td>{{ $batch->lineLabel() }}</td>
                            <td>{{ $batch->product->name ?? '-' }}</td>
                            <td>{{ $batch->creator_display_name }}</td>
                            <td>{{ $batch->created_at?->format('d M Y, H:i') }}</td>
                            <td><span class="{{ $batch->statusBadgeClass() }}">{{ $batch->statusLabel() }}</span></td>
                            <td class="tap-actions">
                                <a href="{{ route('batch-repository.show', $batch) }}" class="tap-btn-outline">Details</a>
                                @if ($canAct)
                                    <button type="button" class="tap-btn-approve"
                                        data-action="approve"
                                        data-url="{{ route('task-approval.approve', $batch) }}"
                                        data-batch="{{ $batch->batch_number }}"
                                        data-step="{{ $batch->status === 'submitted' ? 'supervisor' : 'manager' }}">
                                        Approve
                                    </button>
                                    <button type="button" class="tap-btn-return"
                                        data-action="return"
                                        data-url="{{ route('task-approval.return', $batch) }}"
                                        data-batch="{{ $batch->batch_number }}"
                                        data-step="{{ $batch->status === 'submitted' ? 'supervisor' : 'manager' }}">
                                        Return
                                    </button>
                                    <button type="button" class="tap-btn-reject"
                                        data-action="reject"
                                        data-url="{{ route('task-approval.reject', $batch) }}"
                                        data-batch="{{ $batch->batch_number }}"
                                        data-step="{{ $batch->status === 'submitted' ? 'supervisor' : 'manager' }}">
                                        Reject
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="brp-empty">No batches currently awaiting approval.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Approve/Reject --}}
    <div class="tap-modal-backdrop" id="tap-modal-backdrop">
        <div class="tap-modal">
            <h4 id="tap-modal-title">Approve Batch</h4>
            <p id="tap-modal-batch" class="tap-modal-batch"></p>

            <form method="POST" id="tap-modal-form">
                @csrf

                {{-- Fields khusus Supervisor saat Approve --}}
                <div id="tap-spv-fields" style="display: none; margin-bottom: 1.1rem;">
                    {{-- 1. Laporan Penyimpangan --}}
                    <div class="tap-field-group">
                        <label class="tap-label-strong">Deviation Report*</label>
                        <div class="tap-radio-group">
                            <label class="tap-radio-label">
                                <input type="radio" name="laporan_penyimpangan" value="tidak" checked id="radio-penyimpangan-tidak">
                                <span>No</span>
                            </label>
                            <label class="tap-radio-label">
                                <input type="radio" name="laporan_penyimpangan" value="ada" id="radio-penyimpangan-ada">
                                <span>Yes</span>
                            </label>
                        </div>

                        <div id="wrap-penyimpangan-table" style="display: none; margin-top: 0.6rem;">
                            <p class="tap-sub-label">If Yes :</p>
                            <table class="tap-inner-table" id="table-penyimpangan">
                                <thead>
                                    <tr>
                                        <th style="width: 48%;">Deviation No.</th>
                                        <th style="width: 44%;">Deviation Status</th>
                                        <th style="width: 8%; text-align: center;"></th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-penyimpangan">
                                    <tr>
                                        <td><input type="text" name="penyimpangan_nomor[]" placeholder="E.g., DEV/2026/001" class="tap-input-sm"></td>
                                        <td><input type="text" name="penyimpangan_status[]" placeholder="E.g., Closed" class="tap-input-sm"></td>
                                        <td style="text-align: center;"><button type="button" class="tap-btn-remove-row" title="Remove row">&times;</button></td>
                                    </tr>
                                </tbody>
                            </table>
                            <button type="button" class="tap-btn-add-row" id="btn-add-penyimpangan">+ Add Row</button>
                        </div>
                        <div id="wrap-penyimpangan-na" style="font-size: 0.78rem; color: var(--text-secondary); margin-top: 0.35rem;">
                            <em>Status auto-fill: N/A</em>
                        </div>
                    </div>

                    {{-- 2. Change Control --}}
                    <div class="tap-field-group" style="margin-top: 0.85rem;">
                        <label class="tap-label-strong">Change Control*</label>
                        <div class="tap-radio-group">
                            <label class="tap-radio-label">
                                <input type="radio" name="change_control" value="tidak" checked id="radio-cc-tidak">
                                <span>No</span>
                            </label>
                            <label class="tap-radio-label">
                                <input type="radio" name="change_control" value="ada" id="radio-cc-ada">
                                <span>Yes</span>
                            </label>
                        </div>

                        <div id="wrap-cc-table" style="display: none; margin-top: 0.6rem;">
                            <p class="tap-sub-label">If Yes :</p>
                            <table class="tap-inner-table" id="table-cc">
                                <thead>
                                    <tr>
                                        <th style="width: 48%;">FUP No.</th>
                                        <th style="width: 44%;">FUP Status</th>
                                        <th style="width: 8%; text-align: center;"></th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-cc">
                                    <tr>
                                        <td><input type="text" name="change_control_nomor[]" placeholder="E.g., FUP/2026/001" class="tap-input-sm"></td>
                                        <td><input type="text" name="change_control_status[]" placeholder="E.g., Closed" class="tap-input-sm"></td>
                                        <td style="text-align: center;"><button type="button" class="tap-btn-remove-row" title="Remove row">&times;</button></td>
                                    </tr>
                                </tbody>
                            </table>
                            <button type="button" class="tap-btn-add-row" id="btn-add-cc">+ Add Row</button>
                        </div>
                        <div id="wrap-cc-na" style="font-size: 0.78rem; color: var(--text-secondary); margin-top: 0.35rem;">
                            <em>Status auto-fill: N/A</em>
                        </div>
                    </div>
                </div>

                <label for="tap-modal-note" id="tap-modal-note-label">Remarks (optional)</label>
                <textarea id="tap-modal-note" name="note" rows="3" placeholder="Enter remarks or reason here..."></textarea>

                {{-- Electronic Signature Authentication --}}
                <div class="tap-modal-esign">
                    <p>
                        By confirming with your password, you certify that you have reviewed the batch records and attest to this action.
                    </p>
                    <label for="tap-modal-password">
                        Confirm Password <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="password" id="tap-modal-password" name="password" required autocomplete="current-password" placeholder="Enter your login password">
                </div>

                <p class="tap-modal-error" id="tap-modal-error"></p>

                <div class="tap-modal-actions">
                    <button type="button" class="tap-btn-outline" id="tap-modal-cancel">Cancel</button>
                    <button type="submit" class="brp-btn-primary" id="tap-modal-submit">Confirm</button>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
    <script src="{{ asset('js/task-approval.js') }}?v={{ filemtime(public_path('js/task-approval.js')) }}" defer></script>
@endpush

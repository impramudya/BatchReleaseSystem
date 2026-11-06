@extends('layouts.app')

@php
    $isReopened = isset($batch) && $batch->status === 'reopened';
    $isReturned = isset($batch) && $batch->status === 'returned';
    $pageHeading = isset($batch) 
        ? ($isReopened ? 'Edit Revision — '.$batch->batch_number : ($isReturned ? 'Edit Returned Batch — '.$batch->batch_number : 'Edit Draft — '.$batch->batch_number)) 
        : 'Finished Product Release Evaluation Form';
@endphp

@section('title', $pageHeading)
@section('page-title', $pageHeading)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/batch-form.css') }}?v={{ filemtime(public_path('css/batch-form.css')) }}">
    @if ($isReopened)
        <link rel="stylesheet" href="{{ asset('css/task-approval.css') }}?v={{ filemtime(public_path('css/task-approval.css')) }}">
    @endif
@endpush

@section('content')

    <nav class="bfm-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span>&rsaquo;</span>
        <span>Finished Product Release Evaluation Form</span>
    </nav>

    <p class="bfm-line-tag">{{ $line->parent ? $line->parent->name . ' / ' . $line->name : $line->name }}</p>

    @if ($errors->any())
        <div class="bfm-flash bfm-flash-error">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($isReturned)
        @php
            $lastReturnedApproval = $batch->approvals->where('status', 'returned')->sortByDesc('order_no')->first();
        @endphp
        <div class="bfm-flash-warning">
            <div class="bfm-flash-title">
                <svg viewBox="0 0 20 20" fill="currentColor" style="width: 18px; height: 18px; color: #d97706; flex-shrink: 0;"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <span>Batch Returned for Correction ({{ $lastReturnedApproval?->stepLabel() }})</span>
            </div>
            @if ($lastReturnedApproval?->note)
                <p><strong>Reason:</strong> {{ $lastReturnedApproval->note }}</p>
            @endif
        </div>
    @endif

    <form action="{{ isset($batch) ? route('batch-form.update', $batch) : route('batch-form.store') }}" method="POST" id="batch-form">
        @csrf
        @if (isset($batch))
            @method('PUT')
        @endif
        <input type="hidden" name="production_line_id" value="{{ $line->id }}">

        {{-- ================= HEADER FORM ================= --}}
        <div class="bfm-card">
            <div class="bfm-card-header">
                <h3>
                    <svg class="bfm-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 3.5h10v13H5z"/><path d="M7.5 7h5M7.5 10h5M7.5 13h3"/></svg>
                    Form Header &mdash; Batch Information
                </h3>
                <span class="{{ $isReopened || $isReturned ? 'bfm-badge-reopened' : 'bfm-badge-draft' }}">{{ $isReopened ? 'Reopened for Revision' : ($isReturned ? 'Returned for Correction' : 'Draft') }}</span>
            </div>

            <div class="bfm-grid">
                <div class="bfm-field">
                    <label for="product_id">Product Code <span class="bfm-required">*</span></label>
                    <select id="product_id" name="product_id" required>
                        <option value="" disabled selected>&mdash; Select Product Code &mdash;</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" data-name="{{ $product->name }}"
                                {{ old('product_id', $batch->product_id ?? null) == $product->id ? 'selected' : '' }}>
                                {{ $product->product_code }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_id') <p class="bfm-error">{{ $message }}</p> @enderror
                </div>

                <div class="bfm-field">
                    <label for="product_name_display">Product Name</label>
                    <input type="text" id="product_name_display" readonly placeholder="Auto-populated upon selecting Product Code">
                </div>

                <div class="bfm-field">
                    <label for="batch_number">Batch Number <span class="bfm-required">*</span></label>
                    <input type="text" id="batch_number" name="batch_number" value="{{ old('batch_number', $batch->batch_number ?? '') }}"
                        placeholder="e.g., BATCH-2026-048" required>
                    @error('batch_number') <p class="bfm-error">{{ $message }}</p> @enderror
                </div>

                <div class="bfm-field">
                    <label for="manufacturer">Manufacturer <span class="bfm-required">*</span></label>
                    <input type="text" id="manufacturer" name="manufacturer" value="{{ old('manufacturer', $batch->manufacturer ?? '') }}"
                        placeholder="e.g., PT Saka Farma Laboratories" required>
                    @error('manufacturer') <p class="bfm-error">{{ $message }}</p> @enderror
                </div>

                <div class="bfm-field">
                    <label for="batch_date">Manufacturing Date <span class="bfm-required">*</span></label>
                    <input type="date" id="batch_date" name="batch_date" value="{{ old('batch_date', isset($batch) ? $batch->batch_date?->toDateString() : now()->toDateString()) }}" required>
                    @error('batch_date') <p class="bfm-error">{{ $message }}</p> @enderror
                </div>

                <div class="bfm-field">
                    <label for="supervisor_id">Assign Supervisor <span class="bfm-required">*</span></label>
                    <select id="supervisor_id" name="supervisor_id" required>
                        <option value="" disabled selected>&mdash; Select Supervisor &mdash;</option>
                        @foreach ($supervisors as $supervisor)
                            <option value="{{ $supervisor->id }}" {{ old('supervisor_id', $batch->supervisor_id ?? null) == $supervisor->id ? 'selected' : '' }}>
                                {{ $supervisor->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('supervisor_id') <p class="bfm-error">{{ $message }}</p> @enderror
                </div>

                <div class="bfm-field">
                    <label for="manager_id">Assign Manager <span class="bfm-required">*</span></label>
                    <select id="manager_id" name="manager_id" required>
                        <option value="" disabled selected>&mdash; Select Manager &mdash;</option>
                        @foreach ($managers as $manager)
                            <option value="{{ $manager->id }}" {{ old('manager_id', $batch->manager_id ?? null) == $manager->id ? 'selected' : '' }}>
                                {{ $manager->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('manager_id') <p class="bfm-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- ================= EVALUATION CHECKLIST ================= --}}
        <div class="bfm-card">
            <div class="bfm-card-header">
                <h3>
                    <svg class="bfm-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 5h.01M5 10h.01M5 15h.01"/><path d="M8.5 5h8M8.5 10h8M8.5 15h8"/></svg>
                    Evaluation Checklist
                </h3>
                <span class="bfm-legend">C = Complies &middot; NC = Not Complies &middot; N/A = Not Applicable</span>
            </div>

            @php $checkableCount = 0; @endphp

            @forelse ($line->categories as $category)
                @if ($category->questions->isNotEmpty())
                    <div class="bfm-category-bar">
                        <span class="bfm-category-code">{{ $category->code }}</span>
                        {{ $category->name }}
                    </div>

                    @php $parentNo = 0; @endphp

                    @foreach ($category->questions as $parent)
                        @php
                            $parentNo++;
                            $hasChildren = $parent->children->isNotEmpty();
                        @endphp

                        {{-- Parent row --}}
                        <div class="bfm-question-row" style="{{ $hasChildren ? 'background: rgba(0,0,0,0.02);' : '' }}">
                            <span class="bfm-question-no">{{ $parentNo }}</span>
                            <div class="bfm-question-content">
                                <span class="bfm-question-text" style="{{ $hasChildren ? 'font-weight: 700; color: var(--text-primary);' : '' }}">
                                    {{ $parent->question }}
                                </span>
                                @if (!empty($parent->details))
                                    <div class="bfm-question-details" style="margin-top: 0.35rem; padding-left: 0.8rem; font-size: 0.82rem; color: var(--text-secondary); line-height: 1.45;">
                                        {!! nl2br(e($parent->details)) !!}
                                    </div>
                                @endif
                            </div>
                            @if (!$hasChildren)
                                @php
                                    $checkableCount++;
                                    $answerValue = old("answers.{$parent->id}", $existingAnswers[$parent->id] ?? null);
                                    $noteValue = old("notes.{$parent->id}", $existingNotes[$parent->id] ?? '');
                                @endphp
                                <div class="bfm-answer-group" data-answer-group>
                                    <label class="bfm-answer-pill bfm-answer-c">
                                        <input type="radio" name="answers[{{ $parent->id }}]" value="C"
                                            {{ $answerValue === 'C' ? 'checked' : '' }}>
                                        C
                                    </label>
                                    <label class="bfm-answer-pill bfm-answer-nc">
                                        <input type="radio" name="answers[{{ $parent->id }}]" value="NC"
                                            {{ $answerValue === 'NC' ? 'checked' : '' }}>
                                        NC
                                    </label>
                                    <label class="bfm-answer-pill bfm-answer-na">
                                        <input type="radio" name="answers[{{ $parent->id }}]" value="NA"
                                            {{ $answerValue === 'NA' ? 'checked' : '' }}>
                                        N/A
                                    </label>
                                </div>
                                <div class="bfm-question-note-wrap">
                                    <input type="text"
                                           name="notes[{{ $parent->id }}]"
                                           value="{{ $noteValue }}"
                                           placeholder="Masukkan keterangan..."
                                           class="bfm-question-note-input"
                                           autocomplete="off">
                                </div>
                            @endif
                        </div>

                        {{-- Child rows (memiliki checkmark & keterangan) --}}
                        @foreach ($parent->children as $child)
                            @php
                                $checkableCount++;
                                $childAnsValue = old("answers.{$child->id}", $existingAnswers[$child->id] ?? null);
                                $childNoteValue = old("notes.{$child->id}", $existingNotes[$child->id] ?? '');
                            @endphp
                            <div class="bfm-question-row" style="padding-left: 2rem;">
                                <span class="bfm-question-no"></span>
                                <div class="bfm-question-content">
                                    <span class="bfm-question-text">{{ $child->question }}</span>
                                    @if (!empty($child->details))
                                        <div class="bfm-question-details" style="margin-top: 0.35rem; padding-left: 0.8rem; font-size: 0.82rem; color: var(--text-secondary); line-height: 1.45;">
                                            {!! nl2br(e($child->details)) !!}
                                        </div>
                                    @endif
                                </div>
                                <div class="bfm-answer-group" data-answer-group>
                                    <label class="bfm-answer-pill bfm-answer-c">
                                        <input type="radio" name="answers[{{ $child->id }}]" value="C"
                                            {{ $childAnsValue === 'C' ? 'checked' : '' }}>
                                        C
                                    </label>
                                    <label class="bfm-answer-pill bfm-answer-nc">
                                        <input type="radio" name="answers[{{ $child->id }}]" value="NC"
                                            {{ $childAnsValue === 'NC' ? 'checked' : '' }}>
                                        NC
                                    </label>
                                    <label class="bfm-answer-pill bfm-answer-na">
                                        <input type="radio" name="answers[{{ $child->id }}]" value="NA"
                                            {{ $childAnsValue === 'NA' ? 'checked' : '' }}>
                                        N/A
                                    </label>
                                </div>
                                <div class="bfm-question-note-wrap">
                                    <input type="text"
                                           name="notes[{{ $child->id }}]"
                                           value="{{ $childNoteValue }}"
                                           placeholder="Masukkan keterangan..."
                                           class="bfm-question-note-input"
                                           autocomplete="off">
                                </div>
                            </div>

                            {{-- Grandson rows (TIDAK memiliki checkmark & keterangan) --}}
                            @foreach ($child->children as $grandson)
                                <div class="bfm-question-row" style="padding-left: 3.5rem; background: rgba(0,0,0,0.01);">
                                    <span class="bfm-question-no"></span>
                                    <div class="bfm-question-content">
                                        <span class="bfm-question-text" style="color: var(--text-secondary); font-size: 0.85rem;">
                                            {{ $grandson->question }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        @endforeach
                    @endforeach
                @endif
            @empty
                <p class="bfm-empty">No active checklist categories configured for {{ $line->parent ? $line->parent->name . ' / ' . $line->name : $line->name }}. Please configure categories in the Checklist Config menu.</p>
            @endforelse

            @if ($checkableCount > 0)
                <div class="bfm-progress-wrap">
                    <span class="bfm-progress-label">Completion Progress</span>
                    <div class="bfm-progress-track">
                        <div class="bfm-progress-fill" id="progress-fill" style="width: 0%"></div>
                    </div>
                    <span class="bfm-progress-count" id="progress-count">0/{{ $checkableCount }}</span>
                </div>
            @endif
        </div>

        {{-- ================= BATCH VALIDASI ================= --}}
        @php
            $lastCategory = $line->categories->filter(fn($c) => $c->questions->isNotEmpty())->last() ?? $line->categories->sortBy('code')->last();
            $lastCode = $lastCategory ? trim($lastCategory->code) : null;
            $validasiPointCode = ($lastCode && ctype_alpha($lastCode[0]))
                ? chr(ord(strtoupper($lastCode[0])) + 1)
                : 'A';
        @endphp
        <div class="bfm-card" id="point-validasi-card">
            <div class="bfm-card-header">
                <h3>
                    <span class="bfm-category-code" style="background:var(--primary); color:#fff; font-weight:700;">{{ $validasiPointCode }}</span>
                    Validation Batch
                </h3>
            </div>
            <div style="padding: 1.4rem;">
                <div class="bfm-field" style="margin-bottom: 1.25rem;">
                    <label style="margin-bottom: 0.6rem;">Validation Batch <span class="bfm-required">*</span></label>
                    <div style="display: flex; gap: 1rem; align-items: center;">
                        <label class="bfm-answer-pill bfm-answer-c" style="cursor: pointer; padding: 0.5rem 1.25rem; font-size: 0.85rem;">
                            <input type="radio" name="batch_validasi" value="ya" id="batch_validasi_ya"
                                {{ old('batch_validasi', $batch->batch_validasi ?? '') === 'ya' ? 'checked' : '' }}>
                            Yes
                        </label>
                        <label class="bfm-answer-pill bfm-answer-nc" style="cursor: pointer; padding: 0.5rem 1.25rem; font-size: 0.85rem;">
                            <input type="radio" name="batch_validasi" value="tidak" id="batch_validasi_tidak"
                                {{ old('batch_validasi', $batch->batch_validasi ?? '') === 'tidak' ? 'checked' : '' }}>
                            No
                        </label>
                    </div>
                    @error('batch_validasi') <p class="bfm-error">{{ $message }}</p> @enderror
                </div>

                {{-- Sub-kondisi Jika Ya --}}
                <div id="sub-validasi-container" class="bfm-sub-container" style="display: {{ old('batch_validasi', $batch->batch_validasi ?? '') === 'ya' ? 'block' : 'none' }};">
                    <p style="font-weight: 600; font-size: 0.85rem; color: var(--text-secondary); margin: 0 0 1rem 0;">If Yes :</p>
                    <div class="bfm-grid" style="padding: 0; gap: 1.2rem 1.5rem;">
                        <div class="bfm-field">
                            <label style="margin-bottom: 0.6rem;">Validation Report <span class="bfm-required">*</span></label>
                            <div style="display: flex; gap: 1rem; align-items: center; min-height: 40px;">
                                <label class="bfm-answer-pill bfm-answer-c" style="cursor: pointer; padding: 0.45rem 1rem; font-size: 0.82rem;">
                                    <input type="radio" name="laporan_validasi" value="ada" id="laporan_validasi_ada"
                                        {{ old('laporan_validasi', $batch->laporan_validasi ?? '') === 'ada' ? 'checked' : '' }}>
                                    Yes
                                </label>
                                <label class="bfm-answer-pill bfm-answer-nc" style="cursor: pointer; padding: 0.45rem 1rem; font-size: 0.82rem;">
                                    <input type="radio" name="laporan_validasi" value="tidak" id="laporan_validasi_tidak"
                                        {{ old('laporan_validasi', $batch->laporan_validasi ?? '') === 'tidak' ? 'checked' : '' }}>
                                    No
                                </label>
                            </div>
                            @error('laporan_validasi') <p class="bfm-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="bfm-field">
                            <label for="nomor_laporan_validasi">Report Number</label>
                            <input type="text" id="nomor_laporan_validasi" name="nomor_laporan_validasi"
                                   value="{{ old('nomor_laporan_validasi', $batch->nomor_laporan_validasi ?? '') }}"
                                   placeholder="E.g., VAL/2026/089...">
                            @error('nomor_laporan_validasi') <p class="bfm-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= ACTIONS ================= --}}
        <div class="bfm-actions">
            @if (isset($batch))
                <a href="{{ route('batch-repository.index') }}" class="bfm-btn-secondary">Cancel</a>
            @endif
            <button type="submit" name="action" value="draft" class="bfm-btn-secondary">
                <svg class="bfm-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 4h9l3 3v9H4z"/><path d="M7 4v4h6V4M7 12h6"/></svg>
                {{ $isReopened ? 'Save Revision Draft' : (isset($batch) ? 'Save Changes' : 'Save Draft') }}
            </button>
            @if ($isReopened)
                <button type="button" id="btn-trigger-resubmit-modal" onclick="openSpvResubmitModal()" class="bfm-btn-primary">
                    <svg class="bfm-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 10l14-6-6 14-2-6-6-2z"/></svg>
                    Complete Revision & Release
                </button>
            @else
                <button type="submit" name="action" value="submit" class="bfm-btn-primary">
                    <svg class="bfm-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 10l14-6-6 14-2-6-6-2z"/></svg>
                    {{ $isReturned ? 'Resubmit to Supervisor' : 'Submit for Supervisor Review' }}
                </button>
            @endif
        </div>

        @if ($isReopened)
            {{-- Modal for Supervisor to adjust Deviation & Change Control before sending to Manager --}}
            <div class="tap-modal-backdrop" id="spv-resubmit-modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.65); align-items: center; justify-content: center; z-index: 1000;">
                <div class="tap-modal" style="background: var(--surface); border: 1px solid var(--border); border-radius: 8px; width: 100%; max-width: 580px; max-height: 90vh; overflow-y: auto; padding: 1.4rem; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.8rem; border-bottom: 1px solid var(--border); padding-bottom: 0.6rem;">
                        <h4 style="margin: 0; font-size: 1rem; font-weight: 600; color: var(--text-primary);">Review & Complete Revision</h4>
                        <button type="button" id="btn-close-spv-modal" onclick="closeSpvResubmitModal()" style="background: none; border: none; font-size: 1.4rem; cursor: pointer; color: var(--text-secondary);">&times;</button>
                    </div>
                    <p style="margin: 0 0 1rem; font-size: 0.82rem; color: var(--text-secondary); line-height: 1.4;">
                        Please adjust Deviation Report, Change Control (FUP), and review data before officially completing this revision and releasing the batch.
                    </p>

                    {{-- 1. Laporan Penyimpangan --}}
                    <div class="tap-field-group" style="margin-bottom: 1rem;">
                        <label class="tap-label-strong">Deviation Report*</label>
                        <div class="tap-radio-group">
                            <label class="tap-radio-label">
                                <input type="radio" name="laporan_penyimpangan" value="tidak" id="radio-penyimpangan-tidak"
                                    {{ old('laporan_penyimpangan', $batch->laporan_penyimpangan ?? 'tidak') === 'tidak' ? 'checked' : '' }}>
                                <span>No</span>
                            </label>
                            <label class="tap-radio-label">
                                <input type="radio" name="laporan_penyimpangan" value="ada" id="radio-penyimpangan-ada"
                                    {{ old('laporan_penyimpangan', $batch->laporan_penyimpangan ?? 'tidak') === 'ada' ? 'checked' : '' }}>
                                <span>Yes</span>
                            </label>
                        </div>

                        @php
                            $penyimpanganItems = old('penyimpangan_nomor')
                                ? array_map(fn($no, $st) => ['nomor' => $no, 'status' => $st], old('penyimpangan_nomor', []), old('penyimpangan_status', []))
                                : ($batch->penyimpangan_items ?? [['nomor' => '', 'status' => '']]);
                            $hasPenyimpangan = old('laporan_penyimpangan', $batch->laporan_penyimpangan ?? 'tidak') === 'ada';
                        @endphp

                        <div id="wrap-penyimpangan-table" style="display: {{ $hasPenyimpangan ? 'block' : 'none' }}; margin-top: 0.6rem;">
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
                                    @foreach ($penyimpanganItems as $pItem)
                                        @if (($pItem['nomor'] ?? '') !== 'N/A' || count($penyimpanganItems) === 1)
                                            <tr>
                                                <td><input type="text" name="penyimpangan_nomor[]" value="{{ ($pItem['nomor'] ?? '') === 'N/A' ? '' : ($pItem['nomor'] ?? '') }}" placeholder="E.g., DEV/2026/001" class="tap-input-sm" style="width:100%; box-sizing:border-box; padding:0.4rem; font-size:0.8rem; border:1px solid var(--border); border-radius:4px;"></td>
                                                <td><input type="text" name="penyimpangan_status[]" value="{{ ($pItem['status'] ?? '') === 'N/A' ? '' : ($pItem['status'] ?? '') }}" placeholder="E.g., Closed" class="tap-input-sm" style="width:100%; box-sizing:border-box; padding:0.4rem; font-size:0.8rem; border:1px solid var(--border); border-radius:4px;"></td>
                                                <td style="text-align: center;"><button type="button" class="tap-btn-remove-row btn-remove-spv-row" style="background:none; border:none; color:#dc2626; font-size:1.1rem; cursor:pointer;" title="Remove row">&times;</button></td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="tap-btn-add-row" id="btn-add-penyimpangan-spv" style="font-size:0.75rem; padding:0.3rem 0.6rem; cursor:pointer;">+ Add Row</button>
                        </div>
                        <div id="wrap-penyimpangan-na" style="display: {{ $hasPenyimpangan ? 'none' : 'block' }}; font-size: 0.78rem; color: var(--text-secondary); margin-top: 0.35rem;">
                            <em>Status auto-fill: N/A</em>
                        </div>
                    </div>

                    {{-- 2. Change Control --}}
                    <div class="tap-field-group" style="margin-bottom: 1rem;">
                        <label class="tap-label-strong">Change Control*</label>
                        <div class="tap-radio-group">
                            <label class="tap-radio-label">
                                <input type="radio" name="change_control" value="tidak" id="radio-cc-tidak"
                                    {{ old('change_control', $batch->change_control ?? 'tidak') === 'tidak' ? 'checked' : '' }}>
                                <span>No</span>
                            </label>
                            <label class="tap-radio-label">
                                <input type="radio" name="change_control" value="ada" id="radio-cc-ada"
                                    {{ old('change_control', $batch->change_control ?? 'tidak') === 'ada' ? 'checked' : '' }}>
                                <span>Yes</span>
                            </label>
                        </div>

                        @php
                            $ccItems = old('change_control_nomor')
                                ? array_map(fn($no, $st) => ['nomor' => $no, 'status' => $st], old('change_control_nomor', []), old('change_control_status', []))
                                : ($batch->change_control_items ?? [['nomor' => '', 'status' => '']]);
                            $hasCc = old('change_control', $batch->change_control ?? 'tidak') === 'ada';
                        @endphp

                        <div id="wrap-cc-table" style="display: {{ $hasCc ? 'block' : 'none' }}; margin-top: 0.6rem;">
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
                                    @foreach ($ccItems as $cItem)
                                        @if (($cItem['nomor'] ?? '') !== 'N/A' || count($ccItems) === 1)
                                            <tr>
                                                <td><input type="text" name="change_control_nomor[]" value="{{ ($cItem['nomor'] ?? '') === 'N/A' ? '' : ($cItem['nomor'] ?? '') }}" placeholder="E.g., FUP/2026/001" class="tap-input-sm" style="width:100%; box-sizing:border-box; padding:0.4rem; font-size:0.8rem; border:1px solid var(--border); border-radius:4px;"></td>
                                                <td><input type="text" name="change_control_status[]" value="{{ ($cItem['status'] ?? '') === 'N/A' ? '' : ($cItem['status'] ?? '') }}" placeholder="E.g., Closed" class="tap-input-sm" style="width:100%; box-sizing:border-box; padding:0.4rem; font-size:0.8rem; border:1px solid var(--border); border-radius:4px;"></td>
                                                <td style="text-align: center;"><button type="button" class="tap-btn-remove-row btn-remove-spv-row" style="background:none; border:none; color:#dc2626; font-size:1.1rem; cursor:pointer;" title="Remove row">&times;</button></td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="tap-btn-add-row" id="btn-add-cc-spv" style="font-size:0.75rem; padding:0.3rem 0.6rem; cursor:pointer;">+ Add Row</button>
                        </div>
                        <div id="wrap-cc-na" style="display: {{ $hasCc ? 'none' : 'block' }}; font-size: 0.78rem; color: var(--text-secondary); margin-top: 0.35rem;">
                            <em>Status auto-fill: N/A</em>
                        </div>
                    </div>

                    {{-- 3. Catatan Revisi Supervisor --}}
                    @php
                        $latestSpvApproval = isset($batch) ? $batch->approvals?->where('step', 'supervisor')->sortByDesc('order_no')->first() : null;
                        $previousSpvNote = $latestSpvApproval?->note ?? ($batch->keterangan ?? '');
                    @endphp
                    <div style="margin-bottom: 1.2rem;">
                        <label for="supervisor_note" style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--text-primary); margin-bottom: 0.4rem;">Supervisor Revision Note (Optional)</label>
                        <textarea id="supervisor_note" name="supervisor_note" rows="3" placeholder="Enter notes regarding this revision..."
                            style="width: 100%; box-sizing: border-box; padding: 0.6rem 0.8rem; font-family: inherit; font-size: 0.85rem; border: 1px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text-primary);">{{ old('supervisor_note', $previousSpvNote) }}</textarea>
                    </div>

                    <div class="tap-modal-actions" style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--border);">
                        <button type="button" class="bfm-btn-secondary" id="btn-cancel-spv-modal" onclick="closeSpvResubmitModal()">Cancel</button>
                        <button type="submit" name="action" value="submit" id="btn-confirm-spv-resubmit" class="bfm-btn-primary">Confirm & Release Batch</button>
                    </div>
                </div>
            </div>
        @endif

    </form>

@endsection

@push('scripts')
    <script src="{{ asset('js/batch-form.js') }}?v=5" defer></script>
    @if ($isReopened)
    <script>
        function openSpvResubmitModal() {
            var m = document.getElementById('spv-resubmit-modal-backdrop');
            if (m) m.style.display = 'flex';
        }
        function closeSpvResubmitModal() {
            var m = document.getElementById('spv-resubmit-modal-backdrop');
            if (m) m.style.display = 'none';
        }

        (function () {
            function initSpvModal() {
                var rDevNo = document.getElementById('radio-penyimpangan-tidak');
                var rDevYes = document.getElementById('radio-penyimpangan-ada');
                var wrapDevTable = document.getElementById('wrap-penyimpangan-table');
                var wrapDevNa = document.getElementById('wrap-penyimpangan-na');
                if (rDevNo && rDevYes) {
                    rDevNo.onchange = function () {
                        if (wrapDevTable) wrapDevTable.style.display = 'none';
                        if (wrapDevNa) wrapDevNa.style.display = 'block';
                    };
                    rDevYes.onchange = function () {
                        if (wrapDevTable) wrapDevTable.style.display = 'block';
                        if (wrapDevNa) wrapDevNa.style.display = 'none';
                    };
                }

                var rCcNo = document.getElementById('radio-cc-tidak');
                var rCcYes = document.getElementById('radio-cc-ada');
                var wrapCcTable = document.getElementById('wrap-cc-table');
                var wrapCcNa = document.getElementById('wrap-cc-na');
                if (rCcNo && rCcYes) {
                    rCcNo.onchange = function () {
                        if (wrapCcTable) wrapCcTable.style.display = 'none';
                        if (wrapCcNa) wrapCcNa.style.display = 'block';
                    };
                    rCcYes.onchange = function () {
                        if (wrapCcTable) wrapCcTable.style.display = 'block';
                        if (wrapCcNa) wrapCcNa.style.display = 'none';
                    };
                }

                var btnAddDev = document.getElementById('btn-add-penyimpangan-spv');
                var tbodyDev = document.getElementById('tbody-penyimpangan');
                if (btnAddDev && tbodyDev) {
                    btnAddDev.onclick = function () {
                        var tr = document.createElement('tr');
                        tr.innerHTML = '<td><input type="text" name="penyimpangan_nomor[]" placeholder="E.g., DEV/2026/001" class="tap-input-sm" style="width:100%; box-sizing:border-box; padding:0.4rem; font-size:0.8rem; border:1px solid var(--border); border-radius:4px;"></td>' +
                            '<td><input type="text" name="penyimpangan_status[]" placeholder="E.g., Closed" class="tap-input-sm" style="width:100%; box-sizing:border-box; padding:0.4rem; font-size:0.8rem; border:1px solid var(--border); border-radius:4px;"></td>' +
                            '<td style="text-align: center;"><button type="button" class="tap-btn-remove-row btn-remove-spv-row" style="background:none; border:none; color:#dc2626; font-size:1.1rem; cursor:pointer;" title="Remove row">&times;</button></td>';
                        tbodyDev.appendChild(tr);
                    };
                }

                var btnAddCc = document.getElementById('btn-add-cc-spv');
                var tbodyCc = document.getElementById('tbody-cc');
                if (btnAddCc && tbodyCc) {
                    btnAddCc.onclick = function () {
                        var tr = document.createElement('tr');
                        tr.innerHTML = '<td><input type="text" name="change_control_nomor[]" placeholder="E.g., FUP/2026/001" class="tap-input-sm" style="width:100%; box-sizing:border-box; padding:0.4rem; font-size:0.8rem; border:1px solid var(--border); border-radius:4px;"></td>' +
                            '<td><input type="text" name="change_control_status[]" placeholder="E.g., Closed" class="tap-input-sm" style="width:100%; box-sizing:border-box; padding:0.4rem; font-size:0.8rem; border:1px solid var(--border); border-radius:4px;"></td>' +
                            '<td style="text-align: center;"><button type="button" class="tap-btn-remove-row btn-remove-spv-row" style="background:none; border:none; color:#dc2626; font-size:1.1rem; cursor:pointer;" title="Remove row">&times;</button></td>';
                        tbodyCc.appendChild(tr);
                    };
                }

                var modalBackdrop = document.getElementById('spv-resubmit-modal-backdrop');
                if (modalBackdrop) {
                    modalBackdrop.onclick = function (e) {
                        if (e.target && e.target.classList.contains('btn-remove-spv-row')) {
                            var tr = e.target.closest('tr');
                            var tbody = tr ? tr.parentElement : null;
                            if (tbody && tbody.querySelectorAll('tr').length > 1) {
                                tr.remove();
                            } else if (tr) {
                                tr.querySelectorAll('input').forEach(function(i) { i.value = ''; });
                            }
                        }
                    };
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSpvModal);
            } else {
                initSpvModal();
            }
        })();
    </script>
    @endif
@endpush

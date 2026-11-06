@extends('layouts.app')

@section('title', 'SOP Configuration')
@section('page-title', 'SOP Configuration')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sop-config.css') }}?v={{ filemtime(public_path('css/sop-config.css')) }}">
@endpush

@section('content')

    <div id="sop-toast" class="sop-toast">
        <svg id="sop-toast-icon" class="brp-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"></svg>
        <span id="sop-toast-text"></span>
    </div>

    <div class="sop-config-card">
        <div class="sop-config-header">
            <h3 class="sop-config-title">SOP Document Footer Configuration</h3>
            <p class="sop-config-sub">
                Configure the dynamic SOP document number printed on the bottom-left footer of the PDF release evaluation form.
            </p>
        </div>

        <form action="{{ route('sop-config.update') }}" method="POST">
            @csrf
            @method('PUT')

            <table class="sop-table">
                <thead>
                    <tr>
                        <th style="width: 32%;">Production Line</th>
                        <th style="width: 38%;">SOP Document Number</th>
                        <th style="width: 30%;">PDF Footer Preview</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $line)
                        @php
                            $displayName = $line->parent 
                                ? $line->parent->name . ' / ' . $line->name 
                                : $line->name;
                        @endphp
                        <tr>
                            <td>
                                <div class="sop-line-name">{{ $displayName }}</div>
                            </td>
                            <td>
                                <input type="text" 
                                       name="sop_numbers[{{ $line->id }}]" 
                                       id="sop-input-{{ $line->id }}"
                                       value="{{ old('sop_numbers.' . $line->id, $line->sop_number) }}" 
                                       class="sop-input"
                                       placeholder="e.g. SOP-QA-G012.06L1"
                                       required
                                       oninput="updateSopPreview('{{ $line->id }}', this.value)">
                                @error('sop_numbers.' . $line->id)
                                    <p style="color: #dc2626; font-size: 0.78rem; margin: 0.35rem 0 0 0;">{{ $message }}</p>
                                @enderror
                            </td>
                            <td>
                                <div class="sop-preview-box">
                                    <span class="sop-preview-text" id="sop-preview-{{ $line->id }}">
                                        {{ old('sop_numbers.' . $line->id, $line->sop_number ?: '—') }}
                                    </span>
                                    <span>&middot;</span>
                                    <span>Dicetak {{ now()->format('d M Y, H:i') }}</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="sop-actions">
                <button type="submit" class="sop-btn-save">
                    <svg class="brp-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16">
                        <path d="M4 4h9l3 3v9H4z"/><path d="M7 4v4h6V4M7 12h6"/>
                    </svg>
                    Save SOP Numbers
                </button>
            </div>
        </form>
    </div>

@endsection

@push('scripts')
<script>
    function updateSopPreview(id, val) {
        var el = document.getElementById('sop-preview-' + id);
        if (el) {
            el.textContent = val.trim() || '—';
        }
    }

    (function () {
        function showToast(message, type) {
            const toast = document.getElementById("sop-toast");
            const text = document.getElementById("sop-toast-text");
            const icon = document.getElementById("sop-toast-icon");
            if (!toast || !text || !icon) return;

            text.textContent = message;
            toast.className = "sop-toast " + type;
            icon.innerHTML =
                type === "success"
                    ? '<path d="M4 10.5l4 4 8-9"/>'
                    : '<path d="M6 6l8 8M14 6l-8 8"/>';
            setTimeout(function () {
                toast.classList.add("show");
            }, 50);
            setTimeout(function () {
                toast.classList.remove("show");
            }, 3500);
        }

        const flash = {
            status: @json(session('status')),
            error: @json(session('error'))
        };

        if (flash.status) {
            showToast(flash.status, "success");
        } else if (flash.error) {
            showToast(flash.error, "error");
        }
    })();
</script>
@endpush

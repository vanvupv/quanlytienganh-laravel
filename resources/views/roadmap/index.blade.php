@extends('vocabularies.vocabulary')

@section('content_voca')

{{-- Custom Roadmap Page Styles --}}
<style>
    .roadmap-container {
        max-width: 1280px;
        margin: 0 auto;
        padding: 20px 16px 36px;
        font-family: 'Segoe UI', 'Outfit', sans-serif;
    }
    /* Override global parent layout styles (e.g. yellow strong, dark h1/span on green bg) */
    .roadmap-container strong {
        color: #0f172a !important;
        font-weight: 700;
    }
    .roadmap-header h1,
    .roadmap-header h1 span,
    .roadmap-header .roadmap-subtitle,
    .roadmap-header .hc-label,
    .roadmap-header .hc-value,
    .roadmap-header .hc-value span,
    .roadmap-header .hc-sub,
    .roadmap-header .hc-sub span,
    .roadmap-header .p1-progress-top,
    .roadmap-header .p1-progress-top span,
    .roadmap-header .p1-progress-top strong {
        color: #ffffff !important;
    }
    .method-card.mc-vocab p strong   { color: #1d4ed8 !important; }
    .method-card.mc-grammar p strong { color: #15803d !important; }
    .method-card.mc-exam p strong    { color: #b45309 !important; }
    .roadmap-table tbody td.exam-cell strong {
        color: #b45309 !important;
        font-weight: 700;
    }
    .roadmap-footer strong {
        color: #14532d !important;
    }

    /* ─── Actual Roadmap (Blue Theme) ─── */
    .actual-header {
        background: linear-gradient(135deg, #1e3a8a, #2563eb) !important;
    }
    .actual-table thead th {
        background: #1e40af !important;
        border-color: #1e3a8a !important;
    }
    .actual-upload-bar {
        background: #eff6ff;
        border-left: 1px solid #d1d5db;
        border-right: 1px solid #d1d5db;
        border-top: 1px solid #bfdbfe;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }
    .actual-upload-form {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .actual-file-input {
        background: #fff;
        border: 1.5px dashed #3b82f6;
        border-radius: 9px;
        padding: 6px 10px;
        font-size: 12.5px;
        color: #1e3a8a;
        max-width: 260px;
    }
    .actual-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 700;
        border: none;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s;
        white-space: nowrap;
    }
    .actual-btn-primary {
        background: #2563eb;
        color: #fff !important;
    }
    .actual-btn-primary:hover { background: #1d4ed8; }
    .actual-btn-outline {
        background: #fff;
        color: #1e40af !important;
        border: 1px solid #93c5fd;
    }
    .actual-btn-outline:hover { background: #dbeafe; }
    .actual-btn-danger {
        background: #fff;
        color: #b91c1c !important;
        border: 1px solid #fecaca;
    }
    .actual-btn-danger:hover { background: #fee2e2; }
    .actual-alert {
        margin-bottom: 14px;
        padding: 11px 16px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .actual-alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
    }
    .actual-alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fca5a5;
    }
    .actual-status-pill {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }
    .actual-status-completed   { background: #dcfce7; color: #166534; }
    .actual-status-in_progress { background: #fef3c7; color: #b45309; }
    .actual-status-not_started { background: #fee2e2; color: #b91c1c; }
    .actual-empty-state {
        text-align: center;
        padding: 46px 20px;
        color: #475569;
    }
    .actual-empty-state .empty-icon {
        font-size: 44px;
        margin-bottom: 10px;
    }
    .actual-empty-state h3 {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 8px 0;
    }
    .actual-empty-state p {
        font-size: 13px;
        margin: 0 auto 16px;
        max-width: 560px;
        line-height: 1.6;
    }

    /* ─── Top Tab Switcher ─── */
    .roadmap-tabs {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
    }
    .roadmap-tab-pills {
        display: inline-flex;
        background: #f1f5f9;
        padding: 5px;
        border-radius: 12px;
        gap: 6px;
        border: 1px solid #e2e8f0;
    }
    .roadmap-tab-btn {
        border: none;
        background: transparent;
        padding: 9px 18px;
        border-radius: 9px;
        font-size: 13.5px;
        font-weight: 700;
        color: #475569;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .roadmap-tab-btn:hover {
        color: #1a6d3a;
        background: rgba(255,255,255,0.6);
    }
    .roadmap-tab-btn.active {
        background: linear-gradient(135deg, #1a6d3a, #22874a);
        color: #fff;
        box-shadow: 0 3px 10px rgba(26, 109, 58, 0.25);
    }
    .roadmap-quick-links {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .roadmap-quick-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 13px;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 600;
        color: #1f5a33;
        background: #ecfdf5;
        border: 1px solid #bbf7d0;
        text-decoration: none;
        transition: all 0.15s;
    }
    .roadmap-quick-link:hover {
        background: #dcfce7;
        color: #14532d;
        transform: translateY(-1px);
    }

    .roadmap-tab-pane { display: none; }
    .roadmap-tab-pane.active { display: block; }

    /* ─── Green Header Banner ─── */
    .roadmap-header {
        background: linear-gradient(135deg, #1a6d3a, #22874a);
        border-radius: 16px 16px 0 0;
        padding: 26px 30px 22px;
        color: #fff;
    }
    .roadmap-header-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 18px;
    }
    .roadmap-header h1 {
        font-size: 24px;
        font-weight: 800;
        margin: 0;
        letter-spacing: 0.4px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .roadmap-header h1 span.icon { font-size: 28px; }
    .roadmap-subtitle {
        font-size: 13.5px;
        opacity: 0.9;
        margin-top: 5px;
    }

    .header-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 14px;
    }
    .header-card {
        background: rgba(255,255,255, 0.14);
        border: 1px solid rgba(255,255,255, 0.22);
        border-radius: 12px;
        padding: 14px 16px;
        backdrop-filter: blur(4px);
    }
    .header-card .hc-icon { font-size: 24px; margin-bottom: 4px; display: block; }
    .header-card .hc-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.9px;
        font-weight: 700;
        opacity: 0.85;
        margin-bottom: 4px;
    }
    .header-card .hc-value {
        font-size: 14px;
        font-weight: 700;
        line-height: 1.4;
    }
    .header-card .hc-sub {
        font-size: 11.5px;
        opacity: 0.82;
        margin-top: 3px;
        font-weight: 400;
    }

    /* Progress bar inside banner */
    .p1-progress-wrap {
        margin-top: 16px;
        background: rgba(0, 0, 0, 0.16);
        border-radius: 12px;
        padding: 12px 16px;
    }
    .p1-progress-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        font-size: 13px;
        margin-bottom: 8px;
    }
    .p1-progress-bar-bg {
        width: 100%;
        height: 10px;
        border-radius: 999px;
        background: rgba(255,255,255,0.22);
        overflow: hidden;
    }
    .p1-progress-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #86efac, #fde047);
        transition: width 0.35s ease;
    }

    /* ─── Method Cards (3 pillars) ─── */
    .method-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
        background: #f8fafc;
        border-left: 1px solid #d1d5db;
        border-right: 1px solid #d1d5db;
        padding: 16px 20px;
    }
    .method-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        border-top: 3px solid #22874a;
    }
    .method-card.mc-vocab   { border-top-color: #2563eb; }
    .method-card.mc-grammar { border-top-color: #16a34a; }
    .method-card.mc-exam    { border-top-color: #d97706; }
    .method-card-title {
        font-size: 14px;
        font-weight: 800;
        color: #111827;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .method-badge {
        font-size: 11px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #334155;
    }
    .method-card p {
        font-size: 12.5px;
        color: #475569;
        margin: 0;
        line-height: 1.55;
    }

    /* ─── Date Planner Bar ─── */
    .date-planner-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        background: #ecfdf5;
        border-left: 1px solid #d1d5db;
        border-right: 1px solid #d1d5db;
        border-top: 1px solid #bbf7d0;
        padding: 12px 20px;
    }
    .dp-left {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .dp-label {
        font-size: 13px;
        font-weight: 700;
        color: #14532d;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .dp-date-input {
        border: 1.5px solid #22874a;
        border-radius: 8px;
        padding: 5px 10px;
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        background: #fff;
        outline: none;
        cursor: pointer;
    }
    .dp-date-input:focus {
        box-shadow: 0 0 0 3px rgba(34, 135, 74, 0.2);
    }
    .dp-results {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        font-size: 13px;
        color: #1f2937;
    }
    .dp-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fff;
        border: 1px solid #bbf7d0;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 12.5px;
    }
    .dp-chip strong {
        color: #15803d !important;
    }
    .dp-chip.dp-fast strong {
        color: #b45309 !important;
    }
    .week-date-range {
        font-size: 10px;
        color: #059669;
        font-weight: 600;
        white-space: nowrap;
    }

    /* ─── Filter Toolbar ─── */
    .filter-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        background: #fff;
        border-left: 1px solid #d1d5db;
        border-right: 1px solid #d1d5db;
        border-top: 1px solid #e5e7eb;
        padding: 12px 20px;
    }
    .filter-group {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .filter-pill {
        border: 1px solid #d1d5db;
        background: #fff;
        color: #374151;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s;
    }
    .filter-pill:hover {
        border-color: #22874a;
        color: #1a6d3a;
    }
    .filter-pill.active {
        background: #1a6d3a;
        border-color: #1a6d3a;
        color: #fff;
    }
    .status-select {
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 5px 10px;
        font-size: 12.5px;
        color: #374151;
        background: #fff;
        outline: none;
    }

    /* ─── Table ─── */
    .roadmap-table-wrap {
        background: #fff;
        border: 1px solid #d1d5db;
        border-top: none;
        overflow-x: auto;
    }
    .roadmap-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .roadmap-table thead th {
        background: #1f5a33 !important;
        color: #ffffff !important;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 11px 10px;
        text-align: center;
        border: 1px solid #164426;
        white-space: nowrap;
    }
    .roadmap-table tbody tr {
        transition: background 0.15s;
    }
    .roadmap-table tbody tr:nth-child(even) {
        background: #f9fafb;
    }
    .roadmap-table tbody tr:hover {
        background: #ecfdf5;
    }
    .roadmap-table tbody tr.row-completed {
        background: #f0fdf4 !important;
    }
    .roadmap-table tbody tr.row-in-progress {
        background: #fffbeb !important;
    }
    .roadmap-table tbody td {
        padding: 10px 9px;
        border: 1px solid #e5e7eb;
        vertical-align: middle;
        text-align: center;
        color: #374151;
    }
    .roadmap-table tbody td.text-left {
        text-align: left;
    }

    /* Stage & Milestone Badges */
    .session-badge {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        gap: 2px;
    }
    .session-num {
        font-weight: 800;
        font-size: 13.5px;
        color: #14532d;
    }
    .week-sub {
        font-size: 11px;
        color: #6b7280;
        font-weight: 600;
    }
    .stage-pill {
        display: inline-block;
        font-size: 10.5px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        white-space: nowrap;
    }
    .stage-1 { background: #dbeafe; color: #1d4ed8; }
    .stage-2 { background: #dcfce7; color: #15803d; }
    .stage-3 { background: #fef3c7; color: #b45309; }

    .exam-cum-pill {
        display: inline-block;
        font-weight: 800;
        font-size: 12px;
        padding: 3px 9px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #0f172a;
        white-space: nowrap;
    }
    .exam-cum-pill.done-100 {
        background: #16a34a;
        color: #fff;
    }
    .milestone-tag {
        display: inline-block;
        font-size: 11.5px;
        font-weight: 700;
        color: #166534;
        background: #dcfce7;
        padding: 3px 8px;
        border-radius: 6px;
        line-height: 1.35;
    }
    .milestone-tag.milestone-final {
        background: linear-gradient(135deg, #16a34a, #15803d);
        color: #fff;
    }

    /* STT & Grammar Title cells */
    .stt-cell {
        font-size: 15px;
        font-weight: 800;
        color: #276a3e;
        width: 40px;
    }
    .title-cell .step-title {
        font-weight: 700;
        font-size: 14px;
        color: #111827;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .title-cell .step-title .step-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: #dcfce7;
        font-size: 16px;
        flex-shrink: 0;
    }
    .title-cell .step-desc {
        font-size: 12px;
        color: #6b7280;
        margin: 2px 0 0 38px;
        line-height: 1.4;
    }

    /* Status radios */
    .status-cell { min-width: 112px; }
    .status-radio-group {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .status-radio-group label {
        display: flex;
        align-items: center;
        gap: 3px;
        cursor: pointer;
        font-size: 11px;
        color: #6b7280;
        white-space: nowrap;
        margin: 0;
    }
    .status-radio-group input[type="radio"] {
        appearance: none;
        -webkit-appearance: none;
        width: 16px;
        height: 16px;
        border: 2px solid #9ca3af;
        border-radius: 50%;
        cursor: pointer;
        position: relative;
        transition: all 0.2s;
        flex-shrink: 0;
        background: #fff;
    }
    .status-radio-group input[type="radio"]:checked {
        border-color: #64748b;
    }
    .status-radio-group input[type="radio"]:checked::after {
        content: '';
        position: absolute;
        top: 2px; left: 2px;
        width: 8px; height: 8px;
        border-radius: 50%;
        background: #64748b;
    }
    .status-radio-group input[type="radio"].radio-progress:checked {
        border-color: #f59e0b;
    }
    .status-radio-group input[type="radio"].radio-progress:checked::after {
        background: #f59e0b;
    }
    .status-radio-group input[type="radio"].radio-done:checked {
        border-color: #16a34a;
    }
    .status-radio-group input[type="radio"].radio-done:checked::after {
        background: #16a34a;
    }

    /* Notes editable */
    .notes-cell { min-width: 130px; }
    .notes-cell input {
        width: 100%;
        border: none;
        background: transparent;
        font-size: 12px;
        color: #374151;
        outline: none;
        padding: 3px 4px;
        border-bottom: 1px dashed transparent;
    }
    .notes-cell input::placeholder {
        color: #cbd5e1;
        font-style: italic;
    }
    .notes-cell input:focus {
        border-bottom: 1.5px solid #22874a;
        background: rgba(255,255,255,0.8);
    }

    /* ─── Footer Summary ─── */
    .roadmap-footer {
        display: grid;
        grid-template-columns: 1fr 1fr 1.6fr;
        gap: 0;
        border: 1px solid #d1d5db;
        border-top: 2px solid #276a3e;
        border-radius: 0 0 16px 16px;
        overflow: hidden;
        margin-top: -1px;
        background: #fff;
    }
    .footer-block {
        padding: 16px 20px;
        border-right: 1px solid #e5e7eb;
    }
    .footer-block:last-child { border-right: none; }
    .footer-block .fb-title {
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
        color: #276a3e;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .footer-block .fb-title .fb-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: #dcfce7;
        font-size: 13px;
    }
    .fb-stats {
        display: flex;
        gap: 16px;
        font-size: 13px;
        color: #374151;
        flex-wrap: wrap;
    }
    .fb-stats strong { color: #111827; }
    .legend-item {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 12.5px;
        color: #374151;
    }
    .legend-dot {
        width: 11px;
        height: 11px;
        border-radius: 50%;
        display: inline-block;
        border: 2px solid #9ca3af;
    }
    .legend-dot.dot-none     { background: transparent; }
    .legend-dot.dot-progress { background: #f59e0b; border-color: #f59e0b; }
    .legend-dot.dot-done     { background: #16a34a; border-color: #16a34a; }

    .fb-notes-list {
        font-size: 12.5px;
        color: #374151;
        padding-left: 16px;
        margin: 0;
        line-height: 1.7;
    }

    .roadmap-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 16px;
    }

    /* Toast */
    .roadmap-toast {
        position: fixed;
        bottom: 24px;
        right: 24px;
        background: #14532d;
        color: #fff;
        padding: 10px 18px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 8px 24px rgba(0,0,0,0.18);
        opacity: 0;
        transform: translateY(10px);
        pointer-events: none;
        transition: all 0.25s ease;
        z-index: 9999;
    }
    .roadmap-toast.show {
        opacity: 1;
        transform: translateY(0);
    }

    @media (max-width: 960px) {
        .method-grid { grid-template-columns: 1fr; }
        .header-cards { grid-template-columns: 1fr 1fr; }
        .roadmap-footer { grid-template-columns: 1fr; }
        .footer-block { border-right: none; border-bottom: 1px solid #e5e7eb; }
        .footer-block:last-child { border-bottom: none; }
    }
    @media (max-width: 600px) {
        .header-cards { grid-template-columns: 1fr; }
    }
</style>

@php
    $activeTab = request('tab', (session('actual_success') || session('actual_error')) ? 'actual' : 'phase1');
    if (!in_array($activeTab, ['phase1', 'actual', 'grammar11'], true)) {
        $activeTab = 'phase1';
    }
@endphp

<div class="roadmap-container">

    {{-- ═══ FLASH ALERTS ═══ --}}
    @if(session('actual_success'))
        <div class="actual-alert actual-alert-success">✅ {{ session('actual_success') }}</div>
    @endif
    @if(session('actual_error'))
        <div class="actual-alert actual-alert-error">⚠️ {{ session('actual_error') }}</div>
    @endif
    @if($errors->has('actual_excel_file'))
        <div class="actual-alert actual-alert-error">⚠️ {{ $errors->first('actual_excel_file') }}</div>
    @endif

    {{-- ═══ TOP TAB SWITCHER ═══ --}}
    <div class="roadmap-tabs">
        <div class="roadmap-tab-pills">
            <button type="button" class="roadmap-tab-btn {{ $activeTab === 'phase1' ? 'active' : '' }}" data-tab="phase1">
                🚀 Lộ trình Dự kiến (24 Buổi)
            </button>
            <button type="button" class="roadmap-tab-btn {{ $activeTab === 'actual' ? 'active' : '' }}" data-tab="actual">
                📊 Lộ trình Thực tế (Excel)
                @if($actualRoadmapStats['total_sessions'] > 0)
                    <span style="background: rgba(255,255,255,0.22); padding: 1px 7px; border-radius: 999px; font-size: 11px;">
                        {{ $actualRoadmapStats['total_sessions'] }}
                    </span>
                @endif
            </button>
            <button type="button" class="roadmap-tab-btn {{ $activeTab === 'grammar11' ? 'active' : '' }}" data-tab="grammar11">
                📖 11 Chủ đề Ngữ pháp
            </button>
        </div>
        <div class="roadmap-quick-links">
            <a href="{{ route('vocabulary.index') }}" class="roadmap-quick-link">📘 Kho Từ vựng</a>
            <a href="{{ route('grammar.index') }}" class="roadmap-quick-link">📖 Ngữ pháp</a>
            <a href="{{ route('assessments.index') }}" class="roadmap-quick-link">📝 Luyện Đề thi</a>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 1: GIAI ĐOẠN 1 — LỘ TRÌNH DỰ KIẾN 24 BUỔI (12 TUẦN)          --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div id="tab-phase1" class="roadmap-tab-pane {{ $activeTab === 'phase1' ? 'active' : '' }}">

        {{-- GREEN HEADER BANNER --}}
        <div class="roadmap-header">
            <div class="roadmap-header-top">
                <div>
                    <h1>
                        <span class="icon">🚀</span>
                        GIAI ĐOẠN 1: LỘ TRÌNH CHINH PHỤC TIẾNG ANH CƠ BẢN
                    </h1>
                    <div class="roadmap-subtitle">
                        2.000 Từ vựng (3 vòng lọc sai) · 11 Chủ đề ngữ pháp (3 lượt) · 100 Đề thi TACB (10 + 11 + 12)
                    </div>
                </div>
            </div>

            <div class="header-cards">
                <div class="header-card">
                    <span class="hc-icon">🎯</span>
                    <div class="hc-label">Khối Lượng Giai Đoạn 1</div>
                    <div class="hc-value">2.000 Từ + 11 CĐ NP + 100 Đề</div>
                    <div class="hc-sub">Ôn chắc, đã tính cả thời gian nghỉ & chữa đề</div>
                </div>
                <div class="header-card">
                    <span class="hc-icon">🗓️</span>
                    <div class="hc-label">Lịch Học Chuẩn</div>
                    <div class="hc-value">2 buổi / tuần × 6 tiếng</div>
                    <div class="hc-sub">12 giờ / tuần · Khởi đầu 2h TV + 2h NP + 2h Đề</div>
                </div>
                <div class="header-card">
                    <span class="hc-icon">⏱️</span>
                    <div class="hc-label">Thời Gian Hoàn Thành</div>
                    <div class="hc-value">~3 tháng (12 tuần · 84 ngày)</div>
                    <div class="hc-sub">Dự kiến xong: <span id="p1BannerEndDate" style="font-weight:700; text-decoration:underline;">—</span></div>
                </div>
                <div class="header-card">
                    <span class="hc-icon">📈</span>
                    <div class="hc-label">Tiến Độ Hiện Tại</div>
                    <div class="hc-value">
                        <span id="p1CardCompleted">{{ $phase1Stats['completed'] }}</span> / {{ $phase1Stats['total'] }} buổi
                        (<span id="p1CardPct">{{ $phase1Stats['pct'] }}</span>%)
                    </div>
                    <div class="hc-sub">
                        <span id="p1CardHours">{{ $phase1Stats['completed_hours'] }}</span>/{{ $phase1Stats['total_hours'] }} giờ ·
                        <span id="p1CardExams">{{ $phase1Stats['completed_exams'] }}</span>/100 đề
                    </div>
                </div>
            </div>

            {{-- LIVE PROGRESS BAR --}}
            <div class="p1-progress-wrap">
                <div class="p1-progress-top">
                    <span><strong>Tiến độ Giai đoạn 1:</strong> <span id="p1BarText">{{ $phase1Stats['completed'] }}/{{ $phase1Stats['total'] }} buổi đã hoàn thành</span></span>
                    <span><strong><span id="p1BarPct">{{ $phase1Stats['pct'] }}</span>%</strong></span>
                </div>
                <div class="p1-progress-bar-bg">
                    <div class="p1-progress-bar-fill" id="p1BarFill" style="width: {{ $phase1Stats['pct'] }}%;"></div>
                </div>
            </div>
        </div>

        {{-- 3 METHOD SUMMARY CARDS --}}
        <div class="method-grid">
            <div class="method-card mc-vocab">
                <div class="method-card-title">
                    <span>📘 2.000 Từ vựng</span>
                    <span class="method-badge">30p / 100 từ</span>
                </div>
                <p>
                    <strong>Phương pháp:</strong> Ghi từ và nghĩa của từ (18 giây/từ).<br>
                    <strong>Định mức:</strong> 2h ≈ 300 từ (gồm nghỉ 5–10p/phiên). Ôn 3 vòng lọc từ sai: V1 (2000 từ) → V2 (~900–1000 từ) → V3 (~400 từ).
                </p>
            </div>
            <div class="method-card mc-grammar">
                <div class="method-card-title">
                    <span>📖 11 Chủ đề Ngữ pháp</span>
                    <span class="method-badge">2h30p / lượt</span>
                </div>
                <p>
                    <strong>Phương pháp:</strong> Chép đủ kiến thức trong tài liệu (trừ ví dụ).<br>
                    <strong>Định mức:</strong> ~3h/lượt (gồm nghỉ). Vòng 1 chép chuẩn, Vòng 2–3 gấp tài liệu tự viết lại công thức, dùng 100 đề làm ví dụ thực chiến.
                </p>
            </div>
            <div class="method-card mc-exam">
                <div class="method-card-title">
                    <span>📝 100 Đề thi TACB (10+11+12)</span>
                    <span class="method-badge">40p làm + chữa</span>
                </div>
                <p>
                    <strong>Định mức chuẩn:</strong> ~1h/đề (40p làm + ~15p chữa câu sai + 5p nghỉ).<br>
                    <strong>Chiến thuật:</strong> Dồn giờ sau khi xong Ngữ pháp (Buổi 5) và Từ vựng (Buổi 12) để bứt tốc 4–5 đề/buổi.
                </p>
            </div>
        </div>

        {{-- DATE PLANNER BAR (Start Date -> Auto End Date) --}}
        <div class="date-planner-bar">
            <div class="dp-left">
                <label for="p1StartDateInput" class="dp-label">📅 Ngày bắt đầu Giai đoạn 1:</label>
                <input type="date" id="p1StartDateInput" class="dp-date-input" value="{{ $phase1StartDate }}">
            </div>
            <div class="dp-results">
                <span class="dp-chip">
                    🏁 Kết thúc chuẩn (+84 ngày): <strong id="p1EndDateStandard">—</strong>
                </span>
                <span class="dp-chip dp-fast">
                    ⚡ Nếu tăng tốc (+70 ngày): <strong id="p1EndDateFast">—</strong>
                </span>
            </div>
        </div>

        {{-- FILTER TOOLBAR --}}
        <div class="filter-toolbar">
            <div class="filter-group" id="p1StageFilters">
                <button type="button" class="filter-pill active" data-stage="all">Tất cả (24 buổi)</button>
                <button type="button" class="filter-pill" data-stage="1">Chặng 1: Tuần 1–3 (Ngữ pháp)</button>
                <button type="button" class="filter-pill" data-stage="2">Chặng 2: Tuần 4–6 (Từ vựng)</button>
                <button type="button" class="filter-pill" data-stage="3">Chặng 3: Tuần 7–12 (100 Đề)</button>
            </div>
            <div class="filter-group">
                <label for="p1StatusFilter" style="font-size:12px; font-weight:600; color:#475569; margin:0;">Trạng thái:</label>
                <select id="p1StatusFilter" class="status-select">
                    <option value="all">Tất cả</option>
                    <option value="not_started">Chưa học</option>
                    <option value="in_progress">Đang học</option>
                    <option value="completed">Đã hoàn thành</option>
                </select>
            </div>
        </div>

        {{-- 24-SESSION INTERACTIVE TABLE --}}
        <div class="roadmap-table-wrap">
            <table class="roadmap-table" id="phase1ScheduleTable">
                <thead>
                    <tr>
                        <th style="width:76px">BUỔI / TUẦN</th>
                        <th style="width:82px">CHẶNG</th>
                        <th style="min-width:190px; text-align:left;">📘 TỪ VỰNG (2000 TỪ)</th>
                        <th style="min-width:165px; text-align:left;">📖 NGỮ PHÁP (11 CĐ)</th>
                        <th style="min-width:120px; text-align:left;">📝 ĐỀ THI TACB</th>
                        <th style="width:82px">LŨY KẾ ĐỀ</th>
                        <th style="min-width:155px">MỐC HOÀN THÀNH</th>
                        <th style="width:125px">TRẠNG THÁI</th>
                        <th style="min-width:130px">GHI CHÚ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($phase1Sessions as $s)
                    @php
                        $rowClass = $s['status'] === 'completed' ? 'row-completed' : ($s['status'] === 'in_progress' ? 'row-in-progress' : '');
                    @endphp
                    <tr class="p1-session-row {{ $rowClass }}"
                        data-session-id="{{ $s['id'] }}"
                        data-stage="{{ $s['stage'] }}"
                        data-status="{{ $s['status'] }}">
                        <td>
                            <div class="session-badge">
                                <span class="session-num">Buổi {{ $s['session'] }}</span>
                                <span class="week-sub">Tuần {{ $s['week'] }} · {{ $s['hours'] }}h</span>
                                <span class="week-date-range" data-week="{{ $s['week'] }}"></span>
                            </div>
                        </td>
                        <td>
                            <span class="stage-pill stage-{{ $s['stage'] }}">{{ $s['stage_label'] }}</span>
                        </td>
                        <td class="text-left">{{ $s['vocab'] }}</td>
                        <td class="text-left" style="color: {{ str_starts_with($s['grammar'], 'Ôn qua') ? '#6b7280' : '#111827' }};">
                            {{ $s['grammar'] }}
                        </td>
                        <td class="text-left exam-cell"><strong>{{ $s['exam'] }}</strong></td>
                        <td>
                            <span class="exam-cum-pill {{ $s['cumulative_exams'] >= 100 ? 'done-100' : '' }}">
                                {{ $s['cumulative_exams'] }}/100
                            </span>
                        </td>
                        <td>
                            @if(!empty($s['milestone']))
                                <span class="milestone-tag {{ $s['session'] === 24 ? 'milestone-final' : '' }}">
                                    {{ $s['milestone'] }}
                                </span>
                            @else
                                <span style="color:#cbd5e1;">—</span>
                            @endif
                        </td>
                        <td class="status-cell">
                            <div class="status-radio-group">
                                <label title="Chưa học">
                                    <input type="radio" name="p1_status_{{ $s['id'] }}" value="not_started"
                                           class="p1-status-radio" data-session-id="{{ $s['id'] }}"
                                           {{ $s['status'] === 'not_started' ? 'checked' : '' }}>
                                </label>
                                <label title="Đang học">
                                    <input type="radio" name="p1_status_{{ $s['id'] }}" value="in_progress"
                                           class="p1-status-radio radio-progress" data-session-id="{{ $s['id'] }}"
                                           {{ $s['status'] === 'in_progress' ? 'checked' : '' }}>
                                </label>
                                <label title="Đã hoàn thành">
                                    <input type="radio" name="p1_status_{{ $s['id'] }}" value="completed"
                                           class="p1-status-radio radio-done" data-session-id="{{ $s['id'] }}"
                                           {{ $s['status'] === 'completed' ? 'checked' : '' }}>
                                </label>
                            </div>
                        </td>
                        <td class="notes-cell">
                            <input type="text" class="p1-note-input" data-session-id="{{ $s['id'] }}"
                                   value="{{ $s['notes'] }}" placeholder="Ghi chú buổi học...">
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- FOOTER SUMMARY --}}
        <div class="roadmap-footer">
            <div class="footer-block">
                <div class="fb-title">
                    <span class="fb-icon">📊</span> Tổng Quan Giai Đoạn 1
                </div>
                <div class="fb-stats">
                    <div><strong>~3 tháng</strong> dự kiến (12 tuần / 84 ngày)</div>
                    <div><strong>24</strong> buổi (<strong>144</strong> giờ tổng)</div>
                    <div>Dự kiến xong: <strong id="p1FooterEndDate">—</strong></div>
                    <div><strong>2.000</strong> từ · <strong>11</strong> CĐ NP · <strong>100</strong> đề TACB</div>
                </div>
            </div>

            <div class="footer-block">
                <div class="fb-title">
                    <span class="fb-icon">📌</span> Trạng Thái Buổi Học
                </div>
                <div style="display:flex; gap:14px; flex-wrap:wrap;">
                    <span class="legend-item">
                        <span class="legend-dot dot-none"></span> Chưa học (<span id="p1FooterNotStarted">{{ $phase1Stats['not_started'] }}</span>)
                    </span>
                    <span class="legend-item">
                        <span class="legend-dot dot-progress"></span> Đang học (<span id="p1FooterInProgress">{{ $phase1Stats['in_progress'] }}</span>)
                    </span>
                    <span class="legend-item">
                        <span class="legend-dot dot-done"></span> Hoàn thành (<span id="p1FooterCompleted">{{ $phase1Stats['completed'] }}</span>)
                    </span>
                </div>
            </div>

            <div class="footer-block">
                <div class="fb-title">
                    <span class="fb-icon">💡</span> Lưu Ý Thực Chiến
                </div>
                <ul class="fb-notes-list">
                    <li>Ngày nghỉ giữa tuần nên xem lướt lại <strong>10–15 phút</strong> danh sách từ đã ghi để chống quên.</li>
                    <li>Từ Buổi 12+, khi quen đề (40–45p/đề) có thể rút ngắn tổng lộ trình xuống còn <strong>20–21 buổi (~70–74 ngày)</strong>.</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 2: LỘ TRÌNH THỰC TẾ (IMPORT TỪ FILE EXCEL)                    --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div id="tab-actual" class="roadmap-tab-pane {{ $activeTab === 'actual' ? 'active' : '' }}">

        {{-- BLUE HEADER BANNER --}}
        <div class="roadmap-header actual-header">
            <div class="roadmap-header-top">
                <div>
                    <h1>
                        <span class="icon">📊</span>
                        LỘ TRÌNH THỰC TẾ — ĐỐI CHIẾU TIẾN ĐỘ (EXCEL)
                    </h1>
                    <div class="roadmap-subtitle">
                        Nhập nhật ký học tập vào file Excel (.xlsx / .csv) rồi tải lên để theo dõi và so sánh trực tiếp với Lộ trình Dự kiến (24 buổi · 144 giờ · 100 đề)
                    </div>
                </div>
            </div>

            <div class="header-cards">
                <div class="header-card">
                    <span class="hc-icon">📅</span>
                    <div class="hc-label">Buổi Thực Tế / Dự Kiến</div>
                    <div class="hc-value">{{ $actualRoadmapStats['total_sessions'] }} / 24 buổi ({{ $actualRoadmapStats['sessions_pct'] }}%)</div>
                    <div class="hc-sub">Hoàn thành: {{ $actualRoadmapStats['completed_sessions'] }} buổi</div>
                </div>
                <div class="header-card">
                    <span class="hc-icon">⏱️</span>
                    <div class="hc-label">Tổng Giờ Thực Tế</div>
                    <div class="hc-value">{{ $actualRoadmapStats['total_hours'] }} / 144 giờ ({{ $actualRoadmapStats['hours_pct'] }}%)</div>
                    <div class="hc-sub">{{ $actualRoadmapStats['pace_status'] }}</div>
                </div>
                <div class="header-card">
                    <span class="hc-icon">📘</span>
                    <div class="hc-label">Tổng Lượt Từ Vựng Đã Ôn</div>
                    <div class="hc-value">{{ number_format($actualRoadmapStats['total_vocab']) }} từ</div>
                    <div class="hc-sub">Mục tiêu GĐ 1: 2.000 từ (3 vòng lọc sai)</div>
                </div>
                <div class="header-card">
                    <span class="hc-icon">📝</span>
                    <div class="hc-label">Tổng Đề Thi Đã Làm</div>
                    <div class="hc-value">{{ $actualRoadmapStats['total_exams'] }} / 100 đề ({{ $actualRoadmapStats['exams_pct'] }}%)</div>
                    <div class="hc-sub">Trung bình: {{ $actualRoadmapStats['avg_exams_session'] }} đề / buổi</div>
                </div>
            </div>

            {{-- PROGRESS BAR --}}
            <div class="p1-progress-wrap">
                <div class="p1-progress-top">
                    <span><strong>Tiến độ Đề thi thực tế:</strong> {{ $actualRoadmapStats['total_exams'] }}/100 đề · <strong>Giờ học:</strong> {{ $actualRoadmapStats['total_hours'] }}/144h</span>
                    <span><strong>{{ $actualRoadmapStats['exams_pct'] }}%</strong></span>
                </div>
                <div class="p1-progress-bar-bg">
                    <div class="p1-progress-bar-fill" style="width: {{ $actualRoadmapStats['exams_pct'] }}%;"></div>
                </div>
            </div>
        </div>

        {{-- EXCEL UPLOAD & TEMPLATE TOOLBAR --}}
        <div class="actual-upload-bar">
            <form action="{{ route('roadmap.actual.import') }}" method="POST" enctype="multipart/form-data" class="actual-upload-form">
                @csrf
                <input type="file" name="actual_excel_file" accept=".xlsx,.csv" required class="actual-file-input">
                <select name="import_mode" class="status-select" title="Chế độ nhập dữ liệu">
                    <option value="replace">Ghi đè toàn bộ (đồng bộ file tổng)</option>
                    <option value="append">Cộng dồn thêm buổi mới</option>
                </select>
                <button type="submit" class="actual-btn actual-btn-primary">
                    ⬆️ Tải file Excel lên
                </button>
            </form>

            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <a href="{{ route('roadmap.actual.template') }}" class="actual-btn actual-btn-outline">
                    📥 Tải file Excel mẫu (.xlsx)
                </a>
                @if($actualRoadmapStats['total_sessions'] > 0)
                    <a href="{{ route('roadmap.actual.export') }}" class="actual-btn actual-btn-outline">
                        📤 Xuất file hiện tại
                    </a>
                    <form action="{{ route('roadmap.actual.clear') }}" method="POST" style="margin:0;"
                          onsubmit="return confirm('Bạn có chắc muốn xóa toàn bộ dữ liệu Lộ trình Thực tế không?');">
                        @csrf
                        <button type="submit" class="actual-btn actual-btn-danger">🗑️ Xóa dữ liệu</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- ACTUAL ROADMAP TABLE OR EMPTY STATE --}}
        <div class="roadmap-table-wrap">
            @if(count($actualRoadmapLogs) > 0)
                @php $cumActualExams = 0; @endphp
                <table class="roadmap-table actual-table">
                    <thead>
                        <tr>
                            <th style="width:46px">STT</th>
                            <th style="width:98px">NGÀY HỌC</th>
                            <th style="width:125px">BUỔI / TUẦN</th>
                            <th style="width:76px">SỐ GIỜ</th>
                            <th style="min-width:190px; text-align:left;">📘 TỪ VỰNG ĐÃ ÔN</th>
                            <th style="min-width:165px; text-align:left;">📖 NGỮ PHÁP ĐÃ HỌC</th>
                            <th style="min-width:160px; text-align:left;">📝 ĐỀ THI ĐÃ LÀM</th>
                            <th style="width:86px">LŨY KẾ ĐỀ</th>
                            <th style="width:105px">TRẠNG THÁI</th>
                            <th style="min-width:150px; text-align:left;">GHI CHÚ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($actualRoadmapLogs as $idx => $log)
                            @php
                                $cumActualExams += (int) ($log['exams_count'] ?? 0);
                                $st = $log['status'] ?? 'completed';
                            @endphp
                            <tr>
                                <td class="stt-cell" style="color:#1e40af;">{{ $idx + 1 }}</td>
                                <td><strong>{{ $log['study_date_display'] ?? '—' }}</strong></td>
                                <td>{{ $log['session_label'] ?? ('Buổi ' . ($idx + 1)) }}</td>
                                <td><strong>{{ $log['hours'] ?? 0 }}h</strong></td>
                                <td class="text-left">
                                    @if(($log['vocab_count'] ?? 0) > 0)
                                        <span style="display:inline-block; background:#dbeafe; color:#1d4ed8; font-weight:700; font-size:11px; padding:1px 7px; border-radius:999px; margin-bottom:2px;">
                                            +{{ number_format($log['vocab_count']) }} từ
                                        </span><br>
                                    @endif
                                    <span>{{ $log['vocab_detail'] ?: '—' }}</span>
                                </td>
                                <td class="text-left">{{ $log['grammar_detail'] ?: '—' }}</td>
                                <td class="text-left exam-cell">
                                    @if(($log['exams_count'] ?? 0) > 0)
                                        <strong>+{{ $log['exams_count'] }} đề</strong>
                                        @if(!empty($log['exam_detail']))
                                            <div style="font-size:12px; color:#475569; margin-top:2px;">{{ $log['exam_detail'] }}</div>
                                        @endif
                                    @else
                                        <span>{{ $log['exam_detail'] ?: '—' }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="exam-cum-pill {{ $cumActualExams >= 100 ? 'done-100' : '' }}">
                                        {{ $cumActualExams }}/100
                                    </span>
                                </td>
                                <td>
                                    <span class="actual-status-pill actual-status-{{ $st }}">
                                        {{ $log['status_label'] ?? 'Hoàn thành' }}
                                    </span>
                                </td>
                                <td class="text-left" style="font-size:12px; color:#475569;">{{ $log['notes'] ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="actual-empty-state">
                    <div class="empty-icon">📂</div>
                    <h3>Chưa có dữ liệu Lộ trình Thực tế</h3>
                    <p>
                        Bấm <strong>"Tải file Excel mẫu (.xlsx)"</strong> ở góc phải để lấy file chuẩn gồm 10 cột (Ngày học, Buổi/Tuần, Số giờ, Từ vựng, Ngữ pháp, Đề thi, Trạng thái, Ghi chú). Sau khi ghi chép thực tế vào Excel, chọn file và bấm <strong>"Tải file Excel lên"</strong> để hiển thị tại đây.
                    </p>
                    <a href="{{ route('roadmap.actual.template') }}" class="actual-btn actual-btn-primary">
                        📥 Tải file Excel mẫu ngay (.xlsx)
                    </a>
                </div>
            @endif
        </div>

        {{-- ACTUAL FOOTER SUMMARY --}}
        <div class="roadmap-footer" style="border-top-color:#1e40af;">
            <div class="footer-block">
                <div class="fb-title" style="color:#1e40af;">
                    <span class="fb-icon" style="background:#dbeafe;">📁</span> Nguồn Dữ Liệu
                </div>
                <div class="fb-stats">
                    <div>File gần nhất: <strong>{{ $actualRoadmapMeta['filename'] ?? 'Chưa tải lên' }}</strong></div>
                    @if(!empty($actualRoadmapMeta['updated_at']))
                        <div>Cập nhật: <strong>{{ $actualRoadmapMeta['updated_at'] }}</strong></div>
                    @endif
                </div>
            </div>

            <div class="footer-block">
                <div class="fb-title" style="color:#1e40af;">
                    <span class="fb-icon" style="background:#dbeafe;">⚖️</span> Đối Chiếu Dự Kiến
                </div>
                <div class="fb-stats">
                    <div>Dự kiến: <strong>24 buổi / 144h / 100 đề</strong></div>
                    <div>Thực tế: <strong>{{ $actualRoadmapStats['total_sessions'] }} buổi / {{ $actualRoadmapStats['total_hours'] }}h / {{ $actualRoadmapStats['total_exams'] }} đề</strong></div>
                </div>
            </div>

            <div class="footer-block">
                <div class="fb-title" style="color:#1e40af;">
                    <span class="fb-icon" style="background:#dbeafe;">💡</span> Mẹo Dùng Excel Nhanh
                </div>
                <ul class="fb-notes-list">
                    <li>Dùng 1 file Excel tổng duy nhất: mỗi buổi học xong thêm 1 dòng rồi tải lên ở chế độ <strong>Ghi đè toàn bộ</strong>.</li>
                    <li>Hệ thống tự đọc được định dạng ngày Excel (`dd/mm/yyyy`, `yyyy-mm-dd`) và hỗ trợ cả `.xlsx` lẫn `.csv`.</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- TAB 3: CHI TIẾT 11 CHỦ ĐỀ NGỮ PHÁP (GIỮ NGUYÊN TÍNH NĂNG CŨ)     --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div id="tab-grammar11" class="roadmap-tab-pane {{ $activeTab === 'grammar11' ? 'active' : '' }}">

        {{-- GREEN HEADER BANNER --}}
        <div class="roadmap-header">
            <h1 style="margin-bottom: 18px;">
                <span class="icon">📋</span>
                CHI TIẾT 11 CHỦ ĐỀ NGỮ PHÁP
            </h1>

            <div class="header-cards">
                <div class="header-card">
                    <span class="hc-icon">🎯</span>
                    <div class="hc-label">Mục Tiêu</div>
                    <div class="hc-value">{{ $user->target_goal ?? 'Nắm vững 11 chủ đề ngữ pháp nền tảng' }}</div>
                </div>
                <div class="header-card">
                    <span class="hc-icon">📅</span>
                    <div class="hc-label">Thời Gian Ôn Tập</div>
                    <div class="hc-value">2h30p / lượt (~3h gồm nghỉ)</div>
                    <div class="hc-sub">3 lượt trọn bộ: ~8h30p – 9h30p</div>
                </div>
                <div class="header-card">
                    <span class="hc-icon">📚</span>
                    <div class="hc-label">Phương Pháp</div>
                    <div class="hc-value">Chép đủ kiến thức (trừ ví dụ)</div>
                    <div class="hc-sub">Vòng 2–3 gấp tài liệu tự viết lại</div>
                </div>
                <div class="header-card">
                    <span class="hc-icon">🔄</span>
                    <div class="hc-label">Cập Nhật</div>
                    <div class="hc-value">Đánh dấu tiến độ từng chuyên đề</div>
                </div>
            </div>
        </div>

        {{-- TABLE --}}
        <div class="roadmap-table-wrap">
            <table class="roadmap-table" id="roadmapMainTable">
                <thead>
                    <tr>
                        <th style="width:44px">STT</th>
                        <th style="text-align:left; min-width:240px;">DANH SÁCH CẤU TRÚC / KIẾN THỨC</th>
                        <th style="width:90px">SỐ TRANG DỰ KIẾN</th>
                        <th style="width:150px">TÀI LIỆU</th>
                        <th style="width:95px">THỜI GIAN ƯỚC TÍNH</th>
                        <th style="text-align:left; min-width:240px;">ĐỀ THI ĐI KÈM</th>
                        <th style="width:160px">TRẠNG THÁI</th>
                        <th style="width:130px">GHI CHÚ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($customRoadmap as $idx => $step)
                    @php
                        $stepId = $step['id'] ?? ('step_' . ($idx + 1));
                        $status = $step['status'] ?? 'not_started';
                    @endphp
                    <tr data-step-id="{{ $stepId }}">
                        <td class="stt-cell">{{ $idx + 1 }}</td>
                        <td class="title-cell text-left">
                            <div class="step-title">
                                <span class="step-icon">{{ $step['icon'] ?? '📌' }}</span>
                                <span>{{ $step['title'] ?? 'Chuyên đề' }}</span>
                            </div>
                            @if(!empty($step['description']))
                                <div class="step-desc">{{ $step['description'] }}</div>
                            @endif
                        </td>
                        <td>{{ $step['pages'] ?? '—' }}</td>
                        <td style="font-size: 12px;">{{ $step['material'] ?? '—' }}</td>
                        <td><strong>{{ $step['estimated_time'] ?? '—' }}</strong></td>
                        <td style="text-align:left; vertical-align:top; padding:10px;">
                            @php
                                $linkedExams = $stepAssessmentsMap[$stepId] ?? [];
                                $linkedIds = array_column($linkedExams, 'assessment_id');
                                $passedExamsCount = count(array_filter($linkedExams, fn($e) => $e['is_passed']));
                            @endphp

                            @if(count($linkedExams) > 0)
                                <div style="font-size:11px; color:#475569; margin-bottom:6px; font-weight:600;">
                                    Tiến độ đề thi: <span style="color:{{ $passedExamsCount === count($linkedExams) ? '#16a34a' : '#2563eb' }};">{{ $passedExamsCount }}/{{ count($linkedExams) }} đạt</span>
                                </div>
                                <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:8px;">
                                    @foreach($linkedExams as $ex)
                                        <div style="background:#f8fafc; border:1px solid {{ $ex['is_passed'] ? '#bbf7d0' : '#e2e8f0' }}; border-radius:8px; padding:6px 8px; font-size:12px;">
                                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:4px;">
                                                <a href="{{ route('assessments.do', ['id' => $ex['assessment_id'], 'retake' => 1]) }}"
                                                   style="font-weight:600; color:#1e293b; text-decoration:none; line-height:1.3;"
                                                   title="Bấm để làm bài thi này">
                                                    📝 {{ \Illuminate\Support\Str::limit($ex['title'], 36) }}
                                                </a>
                                                <form action="{{ route('assessments.roadmap.detach') }}" method="POST" style="margin:0;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="roadmap_step_id" value="{{ $stepId }}">
                                                    <input type="hidden" name="assessment_id" value="{{ $ex['assessment_id'] }}">
                                                    <button type="submit" title="Gỡ khỏi chặng"
                                                            style="border:none; background:transparent; color:#94a3b8; cursor:pointer; font-size:13px; padding:0 2px; line-height:1;">×</button>
                                                </form>
                                            </div>
                                            <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; margin-top:4px; font-size:11px;">
                                                @if($ex['attempt_count'] > 0)
                                                    <span style="padding:1px 6px; border-radius:999px; font-weight:600; background:{{ $ex['is_passed'] ? '#dcfce7' : '#fee2e2' }}; color:{{ $ex['is_passed'] ? '#15803d' : '#b91c1c' }};">
                                                        {{ $ex['is_passed'] ? '✓ Đạt' : '✕ Chưa đạt' }} {{ $ex['best_percent'] }}% ({{ $ex['attempt_count'] }} lần)
                                                    </span>
                                                @else
                                                    <span style="padding:1px 6px; border-radius:999px; background:#f1f5f9; color:#64748b;">Chưa thi</span>
                                                @endif
                                                <div style="display:flex; gap:6px;">
                                                    <a href="{{ route('assessments.do', ['id' => $ex['assessment_id'], 'retake' => 1]) }}" style="color:#2563eb; text-decoration:none; font-weight:600;">Làm bài</a>
                                                    <a href="{{ route('assessments.history.exam', $ex['assessment_id']) }}" style="color:#64748b; text-decoration:none;">Lịch sử</a>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Form gắn nhanh đề thi từ kho /assessments --}}
                            @php
                                $availableToAttach = ($allAssessmentsForRoadmap ?? collect())->reject(fn($a) => in_array($a->id, $linkedIds));
                            @endphp
                            @if($availableToAttach->isNotEmpty())
                                <form action="{{ route('assessments.roadmap.attach') }}" method="POST" style="display:flex; gap:4px; align-items:center;">
                                    @csrf
                                    <input type="hidden" name="roadmap_step_id" value="{{ $stepId }}">
                                    <select name="assessment_id" required
                                            style="flex:1; min-width:0; font-size:11.5px; padding:4px 6px; border:1px solid #cbd5e1; border-radius:6px; background:#fff; color:#334155;">
                                        <option value="">+ Chọn đề thi gắn vào chặng...</option>
                                        @foreach($availableToAttach as $avail)
                                            <option value="{{ $avail->id }}">{{ \Illuminate\Support\Str::limit($avail->title, 34) }} ({{ $avail->details_count }} câu)</option>
                                        @endforeach
                                    </select>
                                    <button type="submit"
                                            style="border:none; background:#2563eb; color:#fff; font-size:11.5px; font-weight:600; padding:4px 8px; border-radius:6px; cursor:pointer; white-space:nowrap;">
                                        Gắn
                                    </button>
                                </form>
                            @elseif(count($linkedExams) === 0)
                                <a href="{{ route('assessments.import.form') }}" style="font-size:11.5px; color:#2563eb; text-decoration:none;">
                                    + Import đề thi mới
                                </a>
                            @endif
                        </td>
                        <td class="status-cell">
                            <div class="status-radio-group">
                                <label title="Chưa học">
                                    <input type="radio" name="status_{{ $stepId }}" value="not_started"
                                           class="roadmap-status-radio" data-step-id="{{ $stepId }}"
                                           {{ $status === 'not_started' ? 'checked' : '' }}>
                                    <span>Chưa học</span>
                                </label>
                                <label title="Đang học">
                                    <input type="radio" name="status_{{ $stepId }}" value="in_progress"
                                           class="roadmap-status-radio radio-progress" data-step-id="{{ $stepId }}"
                                           {{ $status === 'in_progress' ? 'checked' : '' }}>
                                </label>
                                <label title="Đã hoàn thành">
                                    <input type="radio" name="status_{{ $stepId }}" value="completed"
                                           class="roadmap-status-radio radio-done" data-step-id="{{ $stepId }}"
                                           {{ $status === 'completed' ? 'checked' : '' }}>
                                </label>
                            </div>
                        </td>
                        <td class="notes-cell">
                            <input type="text" class="roadmap-note-input" data-step-id="{{ $stepId }}"
                                   value="{{ $step['notes'] ?? '' }}" placeholder="Ghi chú...">
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- FOOTER SUMMARY --}}
        <div class="roadmap-footer">
            <div class="footer-block">
                <div class="fb-title">
                    <span class="fb-icon">📊</span> Tổng Quan
                </div>
                <div class="fb-stats">
                    <div><strong id="footerTotalSteps">{{ $totalRoadmapSteps }}</strong> chuyên đề</div>
                    <div><strong>2h30p</strong> / lượt</div>
                    <div><strong>3 lượt</strong> (~9h)</div>
                </div>
            </div>

            <div class="footer-block">
                <div class="fb-title">
                    <span class="fb-icon">📌</span> Trạng Thái
                </div>
                <div style="display:flex; gap:14px; flex-wrap:wrap;">
                    <span class="legend-item">
                        <span class="legend-dot dot-none"></span> Chưa học (<span id="footerNotStarted">{{ $notStartedRoadmapSteps }}</span>)
                    </span>
                    <span class="legend-item">
                        <span class="legend-dot dot-progress"></span> Đang học (<span id="footerInProgress">{{ $inProgressRoadmapSteps }}</span>)
                    </span>
                    <span class="legend-item">
                        <span class="legend-dot dot-done"></span> Hoàn thành (<span id="footerCompleted">{{ $completedRoadmapSteps }}</span>)
                    </span>
                </div>
            </div>

            <div class="footer-block">
                <div class="fb-title">
                    <span class="fb-icon">✏️</span> Ghi Chú
                </div>
                <ul class="fb-notes-list">
                    <li>Chép đủ lý thuyết (trừ ví dụ), dùng 100 đề thi TACB làm ví dụ thực chiến.</li>
                    <li>Ghi chú điểm hay sai khi chữa đề vào bản chép lý thuyết.</li>
                </ul>
            </div>
        </div>

        <div class="roadmap-actions">
            <a href="{{ route('profile.index') }}#roadmap-settings-builder-block"
               class="btn btn-outline-success px-4 py-2 fw-bold"
               style="border-radius: 10px; font-size: 13.5px;">
                ⚙️ Tùy Chỉnh Lộ Trình
            </a>
        </div>
    </div>

</div>

<div id="roadmapToast" class="roadmap-toast">✅ Đã lưu tiến độ!</div>

{{-- ═══ INTERACTIVE JS ═══ --}}
<script>
document.addEventListener("DOMContentLoaded", function() {
    const csrfToken = "{{ csrf_token() }}";
    const toastEl = document.getElementById('roadmapToast');
    let toastTimer = null;

    function showToast(msg) {
        toastEl.textContent = msg || '✅ Đã lưu tiến độ!';
        toastEl.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2000);
    }

    // ── 1. Top Tab Switcher ──
    document.querySelectorAll('.roadmap-tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const target = this.dataset.tab;
            document.querySelectorAll('.roadmap-tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.roadmap-tab-pane').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            document.getElementById('tab-' + target).classList.add('active');
        });
    });

    // ── 2. Phase 1 Start Date -> Auto End Date & Week Ranges ──
    const startDateInput = document.getElementById('p1StartDateInput');

    function formatVNDate(dateObj, withYear = true) {
        const d = String(dateObj.getDate()).padStart(2, '0');
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const y = dateObj.getFullYear();
        return withYear ? `${d}/${m}/${y}` : `${d}/${m}`;
    }

    function addDays(baseDate, days) {
        const copy = new Date(baseDate.getTime());
        copy.setDate(copy.getDate() + days);
        return copy;
    }

    function renderPhase1Dates(dateStr) {
        if (!dateStr) return;
        const parts = dateStr.split('-').map(Number);
        if (parts.length !== 3) return;
        const start = new Date(parts[0], parts[1] - 1, parts[2]);

        const endStandard = addDays(start, 84);
        const endFast = addDays(start, 70);

        const endStandardStr = formatVNDate(endStandard, true);
        const endFastStr = formatVNDate(endFast, true);

        const elStd = document.getElementById('p1EndDateStandard');
        const elFast = document.getElementById('p1EndDateFast');
        const elBanner = document.getElementById('p1BannerEndDate');
        const elFooter = document.getElementById('p1FooterEndDate');

        if (elStd) elStd.textContent = endStandardStr;
        if (elFast) elFast.textContent = endFastStr;
        if (elBanner) elBanner.textContent = endStandardStr;
        if (elFooter) elFooter.textContent = endStandardStr;

        // Cập nhật khoảng ngày cho từng Tuần (Tuần 1 -> Tuần 12) trong bảng
        document.querySelectorAll('.week-date-range').forEach(el => {
            const w = parseInt(el.dataset.week, 10);
            if (!isNaN(w) && w >= 1) {
                const wStart = addDays(start, (w - 1) * 7);
                const wEnd = addDays(start, w * 7 - 1);
                el.textContent = `${formatVNDate(wStart, false)} – ${formatVNDate(wEnd, false)}`;
            }
        });
    }

    if (startDateInput) {
        renderPhase1Dates(startDateInput.value);
        startDateInput.addEventListener('change', function() {
            const val = this.value;
            if (!val) return;
            renderPhase1Dates(val);

            fetch("{{ route('roadmap.phase1.start-date') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json"
                },
                body: JSON.stringify({ start_date: val })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('✅ ' + (data.message || 'Đã lưu ngày bắt đầu!'));
                }
            })
            .catch(err => console.error(err));
        });
    }

    // ── 3. Phase 1 Filters (Stage + Status) ──
    let activeStage = 'all';
    let activeStatus = 'all';

    function applyPhase1Filters() {
        document.querySelectorAll('.p1-session-row').forEach(row => {
            const matchStage = activeStage === 'all' || row.dataset.stage === activeStage;
            const matchStatus = activeStatus === 'all' || row.dataset.status === activeStatus;
            row.style.display = (matchStage && matchStatus) ? '' : 'none';
        });
    }

    document.querySelectorAll('#p1StageFilters .filter-pill').forEach(pill => {
        pill.addEventListener('click', function() {
            document.querySelectorAll('#p1StageFilters .filter-pill').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            activeStage = this.dataset.stage;
            applyPhase1Filters();
        });
    });

    const statusFilterEl = document.getElementById('p1StatusFilter');
    if (statusFilterEl) {
        statusFilterEl.addEventListener('change', function() {
            activeStatus = this.value;
            applyPhase1Filters();
        });
    }

    // ── 3. Phase 1 AJAX Save (Status & Notes) ──
    function updatePhase1StatsUI(stats) {
        if (!stats) return;
        document.getElementById('p1CardCompleted').textContent = stats.completed;
        document.getElementById('p1CardPct').textContent = stats.pct;
        document.getElementById('p1CardHours').textContent = stats.completed_hours;
        document.getElementById('p1CardExams').textContent = stats.completed_exams;
        document.getElementById('p1BarText').textContent = stats.completed + '/' + stats.total + ' buổi đã hoàn thành';
        document.getElementById('p1BarPct').textContent = stats.pct;
        document.getElementById('p1BarFill').style.width = stats.pct + '%';
        document.getElementById('p1FooterNotStarted').textContent = stats.not_started;
        document.getElementById('p1FooterInProgress').textContent = stats.in_progress;
        document.getElementById('p1FooterCompleted').textContent = stats.completed;
    }

    function savePhase1Session(payload) {
        return fetch("{{ route('roadmap.phase1.update') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                "Accept": "application/json"
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                updatePhase1StatsUI(data.stats);
                showToast('✅ ' + (data.message || 'Đã lưu tiến độ buổi học!'));
            }
        })
        .catch(err => console.error(err));
    }

    document.querySelectorAll('.p1-status-radio').forEach(radio => {
        radio.addEventListener('change', function() {
            const sessionId = this.dataset.sessionId;
            const newStatus = this.value;
            const row = this.closest('tr');
            if (row) {
                row.dataset.status = newStatus;
                row.classList.remove('row-completed', 'row-in-progress');
                if (newStatus === 'completed') row.classList.add('row-completed');
                if (newStatus === 'in_progress') row.classList.add('row-in-progress');
                applyPhase1Filters();
            }
            savePhase1Session({ session_id: sessionId, status: newStatus });
        });
    });

    document.querySelectorAll('.p1-note-input').forEach(input => {
        let lastVal = input.value;
        const triggerSave = () => {
            if (input.value !== lastVal) {
                lastVal = input.value;
                savePhase1Session({ session_id: input.dataset.sessionId, notes: input.value });
            }
        };
        input.addEventListener('blur', triggerSave);
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.blur();
            }
        });
    });

    // ── 4. Legacy 11 Grammar Topics AJAX Toggle ──
    document.querySelectorAll('.roadmap-status-radio').forEach(function(radio) {
        radio.addEventListener('change', function() {
            const stepId = this.dataset.stepId;
            const newStatus = this.value;

            fetch("{{ route('profile.roadmap.toggle') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json"
                },
                body: JSON.stringify({ step_id: stepId, status: newStatus })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('footerCompleted').textContent = data.completed;
                    let notStarted = 0, inProgress = 0;
                    document.querySelectorAll('.roadmap-status-radio:checked').forEach(function(r) {
                        if (r.value === 'not_started') notStarted++;
                        if (r.value === 'in_progress') inProgress++;
                    });
                    document.getElementById('footerNotStarted').textContent = notStarted;
                    document.getElementById('footerInProgress').textContent = inProgress;
                    showToast('✅ Đã cập nhật chuyên đề ngữ pháp!');
                }
            })
            .catch(err => console.error(err));
        });
    });
});
</script>

@endsection

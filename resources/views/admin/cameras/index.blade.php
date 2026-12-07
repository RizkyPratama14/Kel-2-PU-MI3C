@extends('layouts.app')

@section('title', 'Kelola Unit Kamera - Digicam Padang')

@section('content')
<style>
    /* ============================================================
       KELOLA UNIT KAMERA — THEME PINK & CREAM (DIGICAM PADANG)
       ============================================================ */
    :root {
        --dc-pink-soft: #FFB6C1;
        --dc-pink-accent: #FF7FA2;
        --dc-pink-hover: #E8658B;
        --dc-pink-deep: #B85A7E;
        --dc-cream-bg: #FDFBF7;
        --dc-cream-card: #FAF6ED;
        --dc-blush-bg: #FDF3F5;
        --dc-blush-card: rgba(255, 245, 247, 0.94);
        --dc-text-heading: #2E1C15;
        --dc-text-body: #4A3530;
        --dc-text-muted: #8A7268;
        --dc-border: rgba(255, 127, 162, 0.24);
        --dc-border-strong: rgba(255, 127, 162, 0.48);
        --dc-error: #C93B4B;
        --dc-error-bg: #FFF0F2;
        --dc-error-border: rgba(201, 59, 75, 0.35);
        --dc-success: #2D8A5F;
        --dc-success-bg: #EEF9F3;
        --dc-success-border: rgba(45, 138, 95, 0.3);
        --dc-shadow-sm: 0 4px 14px rgba(74, 53, 48, 0.06);
        --dc-shadow-md: 0 10px 30px rgba(74, 53, 48, 0.09);
    }

    .cam-admin-page {
        margin-top: var(--navbar-height, 72px);
        min-height: calc(100vh - var(--navbar-height, 72px));
        padding: 40px 24px 64px;
        background: linear-gradient(135deg, #FDFBF7 0%, #FEE5EC 52%, #FCE8EE 100%);
        font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .cam-admin-container {
        max-width: 1240px;
        margin: 0 auto;
    }

    /* Header Page */
    .cam-admin-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 28px;
    }

    .cam-admin-kicker {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 14px;
        border-radius: 9999px;
        background: var(--dc-cream-card);
        border: 1px solid var(--dc-border);
        color: var(--dc-pink-deep);
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 10px;
    }

    .cam-admin-title {
        font-size: 1.85rem;
        font-weight: 800;
        color: var(--dc-text-heading);
        margin: 0 0 6px;
        line-height: 1.2;
    }

    .cam-admin-subtitle {
        font-size: 0.92rem;
        color: var(--dc-text-muted);
        margin: 0;
    }

    .cam-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .cam-btn-secondary {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 18px;
        border-radius: 9999px;
        background: #FFFFFF;
        border: 1.5px solid var(--dc-border);
        color: var(--dc-text-body);
        font-family: inherit;
        font-size: 0.86rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.25s ease;
    }

    .cam-btn-secondary:hover {
        border-color: var(--dc-pink-accent);
        color: var(--dc-pink-hover);
        background: #FFF7F9;
    }

    .cam-btn-primary-sm {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 20px;
        border-radius: 9999px;
        background: linear-gradient(135deg, #FF7FA2 0%, #E8658B 100%);
        border: none;
        color: #FFFFFF;
        font-family: inherit;
        font-size: 0.86rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(255, 127, 162, 0.35);
        transition: all 0.25s ease;
    }

    .cam-btn-primary-sm:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(232, 101, 139, 0.42);
    }

    /* Alert Banners */
    .cam-alert {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 18px;
        border-radius: 14px;
        font-size: 0.88rem;
        line-height: 1.55;
        margin-bottom: 22px;
    }

    .cam-alert-success {
        background: var(--dc-success-bg);
        border: 1px solid var(--dc-success-border);
        color: var(--dc-success);
    }

    .cam-alert-error {
        background: var(--dc-error-bg);
        border: 1px solid var(--dc-error-border);
        color: var(--dc-error);
    }

    .cam-alert-list {
        margin: 5px 0 0 18px;
        padding: 0;
    }

    /* Stat Pills */
    .cam-stats-row {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 26px;
    }

    .cam-stat-card {
        background: var(--dc-blush-card);
        border: 1px solid var(--dc-border);
        border-radius: 16px;
        padding: 16px 18px;
        box-shadow: var(--dc-shadow-sm);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .cam-stat-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--dc-text-muted);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 4px;
    }

    .cam-stat-value {
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--dc-text-heading);
        line-height: 1.1;
    }

    .cam-stat-dot {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .cam-stat-dot.total { background: #FFE6EE; color: var(--dc-pink-hover); }
    .cam-stat-dot.tersedia { background: #E7F7EF; color: #2D8A5F; }
    .cam-stat-dot.perbaikan { background: #FFF4DC; color: #B4690E; }
    .cam-stat-dot.tersewa { background: #FCE8F3; color: #B83280; }

    /* Workspace Layout: List + Form */
    .cam-workspace {
        display: grid;
        grid-template-columns: 1.35fr 0.95fr;
        gap: 24px;
        align-items: start;
    }

    .cam-panel {
        background: var(--dc-blush-card);
        border: 1.5px solid var(--dc-border);
        border-radius: 20px;
        box-shadow: var(--dc-shadow-md);
        overflow: hidden;
    }

    .cam-panel-header {
        padding: 20px 24px;
        background: linear-gradient(135deg, #FDFBF7 0%, #FCECF1 100%);
        border-bottom: 1px solid var(--dc-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }

    .cam-panel-title {
        font-size: 1.08rem;
        font-weight: 700;
        color: var(--dc-text-heading);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .cam-panel-badge {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 9999px;
        background: #FFE5ED;
        color: var(--dc-pink-deep);
        border: 1px solid var(--dc-border);
    }

    .cam-panel-badge.mode-edit {
        background: #FFF3D6;
        color: #9A5B00;
        border-color: rgba(180, 105, 14, 0.3);
    }

    /* Filter Bar */
    .cam-filter-bar {
        padding: 16px 24px;
        background: var(--dc-cream-bg);
        border-bottom: 1px solid var(--dc-border);
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .cam-search-input {
        flex: 1;
        min-width: 180px;
        padding: 9px 14px;
        border-radius: 10px;
        border: 1.5px solid var(--dc-border);
        background: #FFFFFF;
        color: var(--dc-text-body);
        font-family: inherit;
        font-size: 0.86rem;
        outline: none;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .cam-search-input:focus {
        border-color: var(--dc-pink-accent);
        box-shadow: 0 0 0 3px rgba(255, 127, 162, 0.16);
    }

    .cam-filter-select {
        padding: 9px 14px;
        border-radius: 10px;
        border: 1.5px solid var(--dc-border);
        background: #FFFFFF;
        color: var(--dc-text-body);
        font-family: inherit;
        font-size: 0.86rem;
        outline: none;
        cursor: pointer;
    }

    .cam-filter-select:focus {
        border-color: var(--dc-pink-accent);
    }

    /* Unit List Cards */
    .cam-unit-list {
        padding: 18px 24px 24px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .cam-unit-item {
        display: grid;
        grid-template-columns: 84px 1fr auto;
        gap: 16px;
        align-items: center;
        padding: 14px;
        border-radius: 16px;
        background: #FFFFFF;
        border: 1.5px solid var(--dc-border);
        transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
    }

    .cam-unit-item:hover {
        transform: translateY(-2px);
        border-color: var(--dc-border-strong);
        box-shadow: 0 8px 22px rgba(255, 127, 162, 0.14);
    }

    .cam-unit-item.is-editing {
        border-color: var(--dc-pink-accent);
        background: #FFF9FB;
        box-shadow: 0 0 0 3px rgba(255, 127, 162, 0.18);
    }

    .cam-thumb-wrap {
        width: 84px;
        height: 84px;
        border-radius: 12px;
        overflow: hidden;
        background: var(--dc-cream-card);
        border: 1px solid var(--dc-border);
        flex-shrink: 0;
    }

    .cam-thumb-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .cam-unit-info {
        min-width: 0;
    }

    .cam-unit-top {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    .cam-unit-name {
        font-size: 1rem;
        font-weight: 700;
        color: var(--dc-text-heading);
        margin: 0;
    }

    .cam-unit-brand {
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--dc-text-muted);
        background: var(--dc-cream-card);
        border: 1px solid var(--dc-border);
        padding: 2px 8px;
        border-radius: 9999px;
    }

    .cam-unit-price {
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--dc-pink-hover);
        margin-bottom: 5px;
    }

    .cam-unit-spec {
        font-size: 0.81rem;
        color: var(--dc-text-muted);
        line-height: 1.5;
        margin: 0;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .cam-unit-actions {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 8px;
    }

    .cam-unit-action-row {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    /* Status Badges */
    .cam-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        white-space: nowrap;
    }

    .cam-status-badge::before {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }

    .cam-status-badge.status-tersedia {
        background: #E8F8F0;
        color: #1F7A4D;
        border: 1px solid rgba(31, 122, 77, 0.25);
    }

    .cam-status-badge.status-perbaikan {
        background: #FFF4DD;
        color: #A66006;
        border: 1px solid rgba(166, 96, 6, 0.28);
    }

    .cam-status-badge.status-tersewa,
    .cam-status-badge.status-disewa {
        background: #FFE5EE;
        color: #C23664;
        border: 1px solid rgba(194, 54, 100, 0.28);
    }

    .cam-edit-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 12px;
        border-radius: 10px;
        background: var(--dc-cream-card);
        border: 1.5px solid var(--dc-border);
        color: var(--dc-text-heading);
        font-family: inherit;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .cam-edit-btn:hover {
        background: var(--dc-pink-accent);
        border-color: var(--dc-pink-accent);
        color: #FFFFFF;
    }

    .cam-delete-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 7px 11px;
        border-radius: 10px;
        background: #FFF0F2;
        border: 1.5px solid var(--dc-error-border);
        color: var(--dc-error);
        font-family: inherit;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .cam-delete-btn:hover {
        background: var(--dc-error);
        border-color: var(--dc-error);
        color: #FFFFFF;
    }

    .cam-empty-state {
        text-align: center;
        padding: 48px 20px;
        background: #FFFFFF;
        border: 1.5px dashed var(--dc-border);
        border-radius: 16px;
        color: var(--dc-text-muted);
    }

    .cam-empty-icon {
        font-size: 2.5rem;
        margin-bottom: 10px;
    }

    /* Form Panel */
    .cam-form-panel {
        position: sticky;
        top: calc(var(--navbar-height, 72px) + 20px);
    }

    .cam-form-body {
        padding: 22px 24px 26px;
    }

    .cam-form-group {
        margin-bottom: 16px;
    }

    .cam-form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .cam-label {
        display: block;
        font-size: 0.83rem;
        font-weight: 600;
        color: var(--dc-text-heading);
        margin-bottom: 6px;
    }

    .cam-req {
        color: var(--dc-error);
        font-weight: 700;
    }

    .cam-input,
    .cam-select,
    .cam-textarea {
        width: 100%;
        padding: 10px 14px;
        border-radius: 11px;
        border: 1.5px solid var(--dc-border);
        background: #FFFFFF;
        color: var(--dc-text-body);
        font-family: inherit;
        font-size: 0.89rem;
        outline: none;
        transition: border-color 0.25s ease, box-shadow 0.25s ease;
        margin: 0;
    }

    .cam-textarea {
        resize: vertical;
        min-height: 92px;
        line-height: 1.55;
    }

    .cam-input:focus,
    .cam-select:focus,
    .cam-textarea:focus {
        border-color: var(--dc-pink-accent);
        box-shadow: 0 0 0 3.5px rgba(255, 127, 162, 0.18);
    }

    .cam-input.is-invalid,
    .cam-select.is-invalid,
    .cam-textarea.is-invalid {
        border-color: var(--dc-error);
        background: #FFF9FA;
    }

    .cam-field-error {
        font-size: 0.78rem;
        font-weight: 500;
        color: var(--dc-error);
        margin-top: 5px;
    }

    /* Image Preview & Upload Zone */
    .cam-upload-zone {
        border: 2px dashed var(--dc-border-strong);
        border-radius: 14px;
        background: var(--dc-cream-bg);
        padding: 14px;
        text-align: center;
        transition: border-color 0.25s ease, background 0.25s ease;
    }

    .cam-upload-zone.is-dragover {
        border-color: var(--dc-pink-hover);
        background: #FFEFF4;
    }

    .cam-upload-zone.is-invalid {
        border-color: var(--dc-error);
        background: #FFF5F6;
    }

    .cam-preview-frame {
        width: 100%;
        height: 190px;
        border-radius: 10px;
        background: #FFFFFF;
        border: 1px solid var(--dc-border);
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        margin-bottom: 12px;
    }

    .cam-preview-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: none;
    }

    .cam-preview-img.has-image {
        display: block;
    }

    .cam-preview-placeholder {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 16px;
        color: var(--dc-text-muted);
        font-size: 0.82rem;
    }

    .cam-preview-placeholder.hidden {
        display: none;
    }

    .cam-file-input {
        display: none;
    }

    .cam-upload-controls {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .cam-upload-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 9999px;
        background: #FFFFFF;
        border: 1.5px solid var(--dc-pink-accent);
        color: var(--dc-pink-hover);
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .cam-upload-label:hover {
        background: var(--dc-pink-accent);
        color: #FFFFFF;
    }

    .cam-clear-photo-btn {
        display: none;
        align-items: center;
        gap: 5px;
        padding: 8px 13px;
        border-radius: 9999px;
        background: #FFF0F2;
        border: 1px solid var(--dc-error-border);
        color: var(--dc-error);
        font-family: inherit;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .cam-clear-photo-btn.visible {
        display: inline-flex;
    }

    .cam-clear-photo-btn:hover {
        background: var(--dc-error);
        color: #FFFFFF;
    }

    .cam-file-meta {
        font-size: 0.76rem;
        color: var(--dc-text-muted);
        margin-top: 8px;
        word-break: break-word;
    }

    /* Form Submit Actions */
    .cam-form-actions {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }

    .cam-submit-btn {
        flex: 1;
        padding: 12px 18px;
        border: none;
        border-radius: 9999px;
        background: linear-gradient(135deg, #FF7FA2 0%, #E8658B 100%);
        color: #FFFFFF;
        font-family: inherit;
        font-size: 0.92rem;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 6px 18px rgba(255, 127, 162, 0.34);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .cam-submit-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 9px 24px rgba(232, 101, 139, 0.42);
    }

    .cam-cancel-btn {
        padding: 12px 18px;
        border-radius: 9999px;
        background: #FFFFFF;
        border: 1.5px solid var(--dc-border);
        color: var(--dc-text-muted);
        font-family: inherit;
        font-size: 0.88rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .cam-cancel-btn:hover {
        border-color: var(--dc-text-muted);
        color: var(--dc-text-heading);
    }

    /* Responsive */
    @media (max-width: 992px) {
        .cam-workspace {
            grid-template-columns: 1fr;
        }
        .cam-form-panel {
            position: static;
        }
        .cam-stats-row {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 600px) {
        .cam-admin-page {
            padding: 28px 14px 48px;
        }
        .cam-stats-row {
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .cam-unit-item {
            grid-template-columns: 68px 1fr;
        }
        .cam-thumb-wrap {
            width: 68px;
            height: 68px;
        }
        .cam-unit-actions {
            grid-column: 1 / -1;
            flex-direction: row;
            justify-content: space-between;
            align-items: center;
            padding-top: 10px;
            border-top: 1px dashed var(--dc-border);
        }
        .cam-form-row {
            grid-template-columns: 1fr;
        }
        .cam-form-actions {
            flex-direction: column;
        }
    }
</style>

@php
    $cameraList = collect($cameras ?? []);
    $isEditMode = isset($editCamera) && $editCamera;

    $storeRoute = \Illuminate\Support\Facades\Route::has('admin.cameras.store')
        ? route('admin.cameras.store')
        : url('/admin/cameras');

    $createRoute = \Illuminate\Support\Facades\Route::has('admin.cameras.create')
        ? route('admin.cameras.create')
        : null;

    if ($isEditMode && \Illuminate\Support\Facades\Route::has('admin.cameras.update')) {
        $formAction = route('admin.cameras.update', $editCamera);
    } elseif ($isEditMode) {
        $formAction = url('/admin/cameras/' . $editCamera->id);
    } else {
        $formAction = $storeRoute;
    }

    $resolvePhotoUrl = function ($cameraOrFoto) {
        if (is_object($cameraOrFoto) && !empty($cameraOrFoto->foto_url)) {
            return $cameraOrFoto->foto_url;
        }
        $foto = is_object($cameraOrFoto) ? ($cameraOrFoto->foto ?? null) : $cameraOrFoto;
        if (empty($foto)) {
            return asset('images/placeholder.svg');
        }
        if (str_starts_with($foto, 'http://') || str_starts_with($foto, 'https://')) {
            return $foto;
        }
        if (file_exists(public_path('storage/' . ltrim($foto, '/')))) {
            return asset('storage/' . ltrim($foto, '/'));
        }
        return asset('images/' . ltrim($foto, '/'));
    };

    $initialPreviewUrl = $isEditMode && (!empty($editCamera->foto_url) || !empty($editCamera->foto))
        ? $resolvePhotoUrl($editCamera)
        : '';

    $totalUnits = $cameraList->count();
    $tersediaCount = $cameraList->filter(fn($c) => strtolower((string) ($c->status ?? '')) === 'tersedia')->count();
    $perbaikanCount = $cameraList->filter(fn($c) => strtolower((string) ($c->status ?? '')) === 'perbaikan')->count();
    $tersewaCount = $cameraList->filter(fn($c) => in_array(strtolower((string) ($c->status ?? '')), ['tersewa', 'disewa'], true))->count();
@endphp

<section class="cam-admin-page">
    <div class="cam-admin-container">

        {{-- Header --}}
        <div class="cam-admin-header">
            <div>
                <span class="cam-admin-kicker">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                        <circle cx="12" cy="13" r="4"></circle>
                    </svg>
                    Manajemen Inventaris
                </span>
                <h1 class="cam-admin-title">Kelola Unit Kamera</h1>
                <p class="cam-admin-subtitle">Tambah, ubah, dan kelola foto serta status unit kamera katalog Digicam Padang.</p>
            </div>

            <div class="cam-header-actions">
                <a href="{{ \Illuminate\Support\Facades\Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin') }}" class="cam-btn-secondary">
                    &larr; Dashboard
                </a>
                @if ($createRoute)
                    <a href="{{ $createRoute }}" id="btnAddNewMode" class="cam-btn-primary-sm">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Tambah Kamera
                    </a>
                @else
                    <button type="button" id="btnAddNewMode" class="cam-btn-primary-sm">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Tambah Unit Baru
                    </button>
                @endif
            </div>
        </div>

        {{-- Session Alerts --}}
        @if (session('success'))
            <div class="cam-alert cam-alert-success" role="status">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="cam-alert cam-alert-error" role="alert">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="cam-alert cam-alert-error" role="alert">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
                <div>
                    <strong>Terdapat kesalahan pengisian form:</strong>
                    <ul class="cam-alert-list">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- Ringkasan Statistik Unit --}}
        <div class="cam-stats-row">
            <div class="cam-stat-card">
                <div>
                    <div class="cam-stat-label">Total Unit</div>
                    <div class="cam-stat-value">{{ $totalUnits }}</div>
                </div>
                <div class="cam-stat-dot total">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                        <circle cx="12" cy="13" r="4"></circle>
                    </svg>
                </div>
            </div>

            <div class="cam-stat-card">
                <div>
                    <div class="cam-stat-label">Tersedia</div>
                    <div class="cam-stat-value">{{ $tersediaCount }}</div>
                </div>
                <div class="cam-stat-dot tersedia">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
            </div>

            <div class="cam-stat-card">
                <div>
                    <div class="cam-stat-label">Perbaikan</div>
                    <div class="cam-stat-value">{{ $perbaikanCount }}</div>
                </div>
                <div class="cam-stat-dot perbaikan">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                    </svg>
                </div>
            </div>

            <div class="cam-stat-card">
                <div>
                    <div class="cam-stat-label">Tersewa</div>
                    <div class="cam-stat-value">{{ $tersewaCount }}</div>
                </div>
                <div class="cam-stat-dot tersewa">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Main Workspace Grid --}}
        <div class="cam-workspace">

            {{-- KOLOM KIRI: DAFTAR UNIT KAMERA --}}
            <div class="cam-panel">
                <div class="cam-panel-header">
                    <h2 class="cam-panel-title">
                        Daftar Unit Kamera
                    </h2>
                    <span class="cam-panel-badge" id="unitCountBadge">{{ $totalUnits }} Unit</span>
                </div>

                <div class="cam-filter-bar">
                    <input type="text"
                           id="unitSearchInput"
                           class="cam-search-input"
                           placeholder="Cari nama kamera, merek, atau spesifikasi...">
                    <select id="unitStatusFilter" class="cam-filter-select" aria-label="Filter status unit">
                        <option value="">Semua Status</option>
                        <option value="tersedia">Tersedia</option>
                        <option value="perbaikan">Perbaikan</option>
                        <option value="tersewa">Tersewa / Disewa</option>
                    </select>
                </div>

                <div class="cam-unit-list" id="cameraUnitList">
                    @forelse ($cameraList as $camera)
                        @php
                            $rawStatus = strtolower((string) ($camera->status ?? 'tersedia'));
                            $statusLabel = (string) ($camera->status ?? 'Tersedia');
                            $statusClass = match ($rawStatus) {
                                'perbaikan'        => 'status-perbaikan',
                                'tersewa', 'disewa'=> 'status-tersewa',
                                default            => 'status-tersedia',
                            };
                            $filterStatusVal = $rawStatus === 'disewa' ? 'tersewa' : $rawStatus;
                            $photoUrl = $resolvePhotoUrl($camera);
                            $specText = $camera->deskripsi ?? $camera->spesifikasi ?? 'Belum ada spesifikasi ringkas.';
                            $editActionUrl = \Illuminate\Support\Facades\Route::has('admin.cameras.update')
                                ? route('admin.cameras.update', $camera)
                                : url('/admin/cameras/' . $camera->id);
                            $editPageUrl = \Illuminate\Support\Facades\Route::has('admin.cameras.edit')
                                ? route('admin.cameras.edit', $camera)
                                : null;
                            $deleteActionUrl = \Illuminate\Support\Facades\Route::has('admin.cameras.destroy')
                                ? route('admin.cameras.destroy', $camera)
                                : url('/admin/cameras/' . $camera->id);
                        @endphp

                        <article class="cam-unit-item {{ ($isEditMode && (int) $editCamera->id === (int) $camera->id) ? 'is-editing' : '' }}"
                                 data-id="{{ $camera->id }}"
                                 data-nama="{{ strtolower($camera->nama ?? '') }}"
                                 data-merek="{{ strtolower($camera->merek ?? '') }}"
                                 data-spec="{{ strtolower($specText) }}"
                                 data-status="{{ $filterStatusVal }}">
                            <div class="cam-thumb-wrap">
                                <img src="{{ $photoUrl }}"
                                     alt="{{ $camera->nama }}"
                                     class="cam-thumb-img"
                                     onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'">
                            </div>

                            <div class="cam-unit-info">
                                <div class="cam-unit-top">
                                    <h3 class="cam-unit-name">{{ $camera->nama }}</h3>
                                    @if (!empty($camera->merek))
                                        <span class="cam-unit-brand">{{ $camera->merek }}</span>
                                    @endif
                                    @if (isset($camera->active_bookings_count))
                                        <span class="cam-unit-brand">Transaksi Aktif: {{ $camera->active_bookings_count }}</span>
                                    @endif
                                </div>
                                <div class="cam-unit-price">
                                    Rp {{ number_format((int) ($camera->harga_per_hari ?? 0), 0, ',', '.') }} / hari
                                </div>
                                <p class="cam-unit-spec">{{ \Illuminate\Support\Str::limit((string) $specText, 110) }}</p>
                            </div>

                            <div class="cam-unit-actions">
                                <span class="cam-status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                <div class="cam-unit-action-row">
                                    <button type="button"
                                            class="cam-edit-btn js-edit-camera-btn"
                                            data-id="{{ $camera->id }}"
                                            data-action="{{ $editActionUrl }}"
                                            data-nama="{{ $camera->nama }}"
                                            data-merek="{{ $camera->merek ?? '' }}"
                                            data-harga="{{ (int) ($camera->harga_per_hari ?? 0) }}"
                                            data-status="{{ $camera->status ?? 'Tersedia' }}"
                                            data-deskripsi="{{ $camera->deskripsi ?? $camera->spesifikasi ?? '' }}"
                                            data-foto="{{ $photoUrl }}">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                        Edit
                                    </button>
                                    @if ($editPageUrl)
                                        <a href="{{ $editPageUrl }}" class="cam-edit-btn" title="Buka halaman edit penuh">Form</a>
                                    @endif
                                    <form method="POST"
                                          action="{{ $deleteActionUrl }}"
                                          onsubmit="return confirm('Yakin ingin menghapus unit {{ addslashes($camera->nama) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="cam-delete-btn" title="Hapus unit">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="cam-empty-state">
                            <div class="cam-empty-icon">📷</div>
                            <h3 style="margin: 0 0 6px; color: var(--dc-text-heading);">Belum Ada Unit Kamera</h3>
                            <p style="margin: 0 0 14px; font-size: 0.86rem;">Gunakan form di samping untuk menambahkan unit kamera pertama Anda.</p>
                            @if ($createRoute)
                                <a href="{{ $createRoute }}" class="cam-btn-primary-sm">+ Tambah Kamera Pertama</a>
                            @endif
                        </div>
                    @endforelse

                    <div id="unitFilterEmpty" class="cam-empty-state" style="display: none;">
                        <div class="cam-empty-icon">🔍</div>
                        <h3 style="margin: 0 0 6px; color: var(--dc-text-heading);">Unit Tidak Ditemukan</h3>
                        <p style="margin: 0; font-size: 0.86rem;">Tidak ada kamera yang cocok dengan pencarian atau filter status.</p>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: FORM TAMBAH / EDIT UNIT KAMERA --}}
            <div class="cam-panel cam-form-panel" id="cameraFormCard">
                <div class="cam-panel-header">
                    <h2 class="cam-panel-title" id="formModeTitle">
                        {{ $isEditMode ? 'Edit Unit Kamera' : 'Tambah Unit Kamera' }}
                    </h2>
                    <span class="cam-panel-badge {{ $isEditMode ? 'mode-edit' : '' }}" id="formModeBadge">
                        {{ $isEditMode ? 'Mode Edit' : 'Unit Baru' }}
                    </span>
                </div>

                <div class="cam-form-body">
                    <form id="cameraUnitForm"
                          method="POST"
                          action="{{ $formAction }}"
                          enctype="multipart/form-data"
                          data-store-action="{{ $storeRoute }}"
                          novalidate>
                        @csrf
                        <input type="hidden"
                               name="_method"
                               id="cameraFormMethod"
                               value="{{ old('_method', $isEditMode ? 'PUT' : 'POST') }}">
                        <input type="hidden"
                               name="camera_id"
                               id="cameraEditId"
                               value="{{ old('camera_id', $isEditMode ? $editCamera->id : '') }}">

                        {{-- Nama Kamera --}}
                        <div class="cam-form-group">
                            <label for="camNama" class="cam-label">
                                Nama Kamera <span class="cam-req">*</span>
                            </label>
                            <input type="text"
                                   id="camNama"
                                   name="nama"
                                   value="{{ old('nama', $isEditMode ? $editCamera->nama : '') }}"
                                   class="cam-input @error('nama') is-invalid @enderror"
                                   placeholder="Contoh: Canon EOS M10"
                                   required>
                            @error('nama')
                                <div class="cam-field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Merek & Harga Sewa --}}
                        <div class="cam-form-row">
                            <div class="cam-form-group">
                                <label for="camMerek" class="cam-label">
                                    Merek <span class="cam-req">*</span>
                                </label>
                                <input type="text"
                                       id="camMerek"
                                       name="merek"
                                       value="{{ old('merek', $isEditMode ? $editCamera->merek : '') }}"
                                       class="cam-input @error('merek') is-invalid @enderror"
                                       placeholder="Contoh: Canon / Sony"
                                       required>
                                @error('merek')
                                    <div class="cam-field-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="cam-form-group">
                                <label for="camHarga" class="cam-label">
                                    Harga Sewa / Hari (Rp) <span class="cam-req">*</span>
                                </label>
                                <input type="number"
                                       id="camHarga"
                                       name="harga_per_hari"
                                       min="0"
                                       step="1000"
                                       value="{{ old('harga_per_hari', $isEditMode ? $editCamera->harga_per_hari : '') }}"
                                       class="cam-input @error('harga_per_hari') is-invalid @enderror"
                                       placeholder="Contoh: 100000"
                                       required>
                                @error('harga_per_hari')
                                    <div class="cam-field-error">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- Pilihan Status --}}
                        @php
                            $selectedStatus = (string) old('status', $isEditMode ? $editCamera->status : 'Tersedia');
                            $selectedStatusLower = strtolower($selectedStatus);
                        @endphp
                        <div class="cam-form-group">
                            <label for="camStatus" class="cam-label">
                                Status Unit <span class="cam-req">*</span>
                            </label>
                            <select id="camStatus"
                                    name="status"
                                    class="cam-select @error('status') is-invalid @enderror"
                                    required>
                                <option value="Tersedia" {{ $selectedStatusLower === 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                                <option value="Perbaikan" {{ $selectedStatusLower === 'perbaikan' ? 'selected' : '' }}>Perbaikan</option>
                                <option value="Tersewa" {{ in_array($selectedStatusLower, ['tersewa', 'disewa'], true) ? 'selected' : '' }}>Tersewa</option>
                            </select>
                            @error('status')
                                <div class="cam-field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Spesifikasi Ringkas --}}
                        <div class="cam-form-group">
                            <label for="camDeskripsi" class="cam-label">
                                Spesifikasi Ringkas <span class="cam-req">*</span>
                            </label>
                            <textarea id="camDeskripsi"
                                      name="deskripsi"
                                      class="cam-textarea @error('deskripsi') is-invalid @enderror"
                                      placeholder="Contoh: 18MP APS-C, Layar Flip 180°, Wi-Fi Transfer, termasuk baterai, charger & memory card."
                                      required>{{ old('deskripsi', $isEditMode ? ($editCamera->deskripsi ?? $editCamera->spesifikasi) : '') }}</textarea>
                            @error('deskripsi')
                                <div class="cam-field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Upload Foto + Image Preview --}}
                        <div class="cam-form-group">
                            <label for="camFoto" class="cam-label">
                                Foto Unit Kamera
                            </label>
                            <div class="cam-upload-zone @error('foto') is-invalid @enderror" id="fotoUploadZone">
                                <div class="cam-preview-frame">
                                    <img id="fotoPreviewImg"
                                         src="{{ $initialPreviewUrl }}"
                                         alt="Preview Foto Kamera"
                                         class="cam-preview-img {{ $initialPreviewUrl ? 'has-image' : '' }}">
                                    <div id="fotoPreviewPlaceholder" class="cam-preview-placeholder {{ $initialPreviewUrl ? 'hidden' : '' }}">
                                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="color: var(--dc-pink-accent);">
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                            <polyline points="21 15 16 10 5 21"></polyline>
                                        </svg>
                                        <span><strong>Preview foto kamera</strong></span>
                                        <span style="font-size: 0.75rem;">Seret gambar ke sini atau pilih file</span>
                                    </div>
                                </div>

                                <input type="file"
                                       id="camFoto"
                                       name="foto"
                                       accept="image/jpeg,image/png,image/webp,image/jpg"
                                       class="cam-file-input">

                                <div class="cam-upload-controls">
                                    <label for="camFoto" class="cam-upload-label">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="17 8 12 3 7 8"></polyline>
                                            <line x1="12" y1="3" x2="12" y2="15"></line>
                                        </svg>
                                        Pilih Gambar
                                    </label>
                                    <button type="button" id="clearFotoBtn" class="cam-clear-photo-btn">
                                        Hapus Pilihan
                                    </button>
                                </div>

                                <div id="fotoMetaInfo" class="cam-file-meta">
                                    Format JPG, PNG, atau WEBP (maks. 2 MB)
                                </div>
                            </div>

                            <div id="fotoClientError" class="cam-field-error" style="display: none;"></div>
                            @error('foto')
                                <div class="cam-field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Action Buttons --}}
                        <div class="cam-form-actions">
                            <button type="submit" id="camSubmitBtn" class="cam-submit-btn">
                                {{ $isEditMode ? 'Simpan Perubahan' : 'Simpan Unit Kamera' }}
                            </button>
                            <button type="button"
                                    id="camCancelEditBtn"
                                    class="cam-cancel-btn"
                                    style="{{ $isEditMode ? '' : 'display: none;' }}">
                                Batal Edit
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formEl = document.getElementById('cameraUnitForm');
    const formCard = document.getElementById('cameraFormCard');
    const formMethodInput = document.getElementById('cameraFormMethod');
    const editIdInput = document.getElementById('cameraEditId');
    const formModeTitle = document.getElementById('formModeTitle');
    const formModeBadge = document.getElementById('formModeBadge');
    const submitBtn = document.getElementById('camSubmitBtn');
    const cancelEditBtn = document.getElementById('camCancelEditBtn');
    const addNewModeBtn = document.getElementById('btnAddNewMode');

    const namaInput = document.getElementById('camNama');
    const merekInput = document.getElementById('camMerek');
    const hargaInput = document.getElementById('camHarga');
    const statusSelect = document.getElementById('camStatus');
    const deskripsiTextarea = document.getElementById('camDeskripsi');

    const fotoInput = document.getElementById('camFoto');
    const uploadZone = document.getElementById('fotoUploadZone');
    const previewImg = document.getElementById('fotoPreviewImg');
    const previewPlaceholder = document.getElementById('fotoPreviewPlaceholder');
    const clearFotoBtn = document.getElementById('clearFotoBtn');
    const fotoMetaInfo = document.getElementById('fotoMetaInfo');
    const fotoClientError = document.getElementById('fotoClientError');

    const searchInput = document.getElementById('unitSearchInput');
    const statusFilter = document.getElementById('unitStatusFilter');
    const unitItems = Array.from(document.querySelectorAll('.cam-unit-item'));
    const unitCountBadge = document.getElementById('unitCountBadge');
    const unitFilterEmpty = document.getElementById('unitFilterEmpty');

    const defaultMetaText = 'Format JPG, PNG, atau WEBP (maks. 2 MB)';
    const allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
    const maxFileSizeBytes = 2 * 1024 * 1024;
    let existingPhotoSnapshot = previewImg && previewImg.classList.contains('has-image')
        ? previewImg.getAttribute('src')
        : '';

    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function showFotoError(message) {
        if (fotoClientError) {
            fotoClientError.textContent = message;
            fotoClientError.style.display = 'block';
        }
        if (uploadZone) {
            uploadZone.classList.add('is-invalid');
        }
    }

    function clearFotoError() {
        if (fotoClientError) {
            fotoClientError.textContent = '';
            fotoClientError.style.display = 'none';
        }
        if (uploadZone) {
            uploadZone.classList.remove('is-invalid');
        }
    }

    function setPreviewImage(srcUrl, metaLabel, showClearButton) {
        if (!previewImg || !previewPlaceholder) return;

        if (srcUrl) {
            previewImg.src = srcUrl;
            previewImg.classList.add('has-image');
            previewPlaceholder.classList.add('hidden');
        } else {
            previewImg.removeAttribute('src');
            previewImg.classList.remove('has-image');
            previewPlaceholder.classList.remove('hidden');
        }

        if (fotoMetaInfo) {
            fotoMetaInfo.textContent = metaLabel || defaultMetaText;
        }

        if (clearFotoBtn) {
            clearFotoBtn.classList.toggle('visible', Boolean(showClearButton));
        }
    }

    function handleSelectedFile(file) {
        clearFotoError();
        if (!file) {
            if (existingPhotoSnapshot) {
                setPreviewImage(existingPhotoSnapshot, 'Menampilkan foto unit saat ini', false);
            } else {
                setPreviewImage('', defaultMetaText, false);
            }
            return;
        }

        if (!allowedMimeTypes.includes(file.type)) {
            fotoInput.value = '';
            showFotoError('Format gambar harus JPG, PNG, atau WEBP.');
            return;
        }

        if (file.size > maxFileSizeBytes) {
            fotoInput.value = '';
            showFotoError('Ukuran gambar maksimal 2 MB.');
            return;
        }

        const reader = new FileReader();
        reader.onload = function (event) {
            const dataUrl = event.target && event.target.result ? String(event.target.result) : '';
            setPreviewImage(
                dataUrl,
                file.name + ' (' + formatFileSize(file.size) + ')',
                true
            );
        };
        reader.onerror = function () {
            showFotoError('Gagal membaca file gambar. Silakan pilih ulang.');
        };
        reader.readAsDataURL(file);
    }

    if (fotoInput) {
        fotoInput.addEventListener('change', function () {
            const file = fotoInput.files && fotoInput.files[0] ? fotoInput.files[0] : null;
            handleSelectedFile(file);
        });
    }

    if (clearFotoBtn && fotoInput) {
        clearFotoBtn.addEventListener('click', function () {
            fotoInput.value = '';
            clearFotoError();
            if (existingPhotoSnapshot) {
                setPreviewImage(existingPhotoSnapshot, 'Kembali ke foto unit saat ini', false);
            } else {
                setPreviewImage('', defaultMetaText, false);
            }
        });
    }

    if (uploadZone && fotoInput) {
        ['dragenter', 'dragover'].forEach(function (eventName) {
            uploadZone.addEventListener(eventName, function (event) {
                event.preventDefault();
                event.stopPropagation();
                uploadZone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (eventName) {
            uploadZone.addEventListener(eventName, function (event) {
                event.preventDefault();
                event.stopPropagation();
                uploadZone.classList.remove('is-dragover');
            });
        });

        uploadZone.addEventListener('drop', function (event) {
            const files = event.dataTransfer ? event.dataTransfer.files : null;
            if (!files || !files.length) return;

            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(files[0]);
            fotoInput.files = dataTransfer.files;
            handleSelectedFile(files[0]);
        });
    }

    function resetToCreateMode() {
        if (!formEl) return;

        formEl.action = formEl.dataset.storeAction || formEl.action;
        if (formMethodInput) formMethodInput.value = 'POST';
        if (editIdInput) editIdInput.value = '';

        if (namaInput) namaInput.value = '';
        if (merekInput) merekInput.value = '';
        if (hargaInput) hargaInput.value = '';
        if (statusSelect) statusSelect.value = 'Tersedia';
        if (deskripsiTextarea) deskripsiTextarea.value = '';
        if (fotoInput) fotoInput.value = '';

        existingPhotoSnapshot = '';
        clearFotoError();
        setPreviewImage('', defaultMetaText, false);

        if (formModeTitle) formModeTitle.textContent = 'Tambah Unit Kamera';
        if (formModeBadge) {
            formModeBadge.textContent = 'Unit Baru';
            formModeBadge.classList.remove('mode-edit');
        }
        if (submitBtn) submitBtn.textContent = 'Simpan Unit Kamera';
        if (cancelEditBtn) cancelEditBtn.style.display = 'none';

        unitItems.forEach(function (item) {
            item.classList.remove('is-editing');
        });

        if (namaInput) namaInput.focus();
    }

    const editButtons = document.querySelectorAll('.js-edit-camera-btn');
    editButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!formEl) return;

            const id = btn.getAttribute('data-id') || '';
            const actionUrl = btn.getAttribute('data-action') || formEl.action;
            const nama = btn.getAttribute('data-nama') || '';
            const merek = btn.getAttribute('data-merek') || '';
            const harga = btn.getAttribute('data-harga') || '';
            const rawStatus = (btn.getAttribute('data-status') || 'Tersedia').toLowerCase();
            const deskripsi = btn.getAttribute('data-deskripsi') || '';
            const fotoUrl = btn.getAttribute('data-foto') || '';

            formEl.action = actionUrl;
            if (formMethodInput) formMethodInput.value = 'PUT';
            if (editIdInput) editIdInput.value = id;

            if (namaInput) namaInput.value = nama;
            if (merekInput) merekInput.value = merek;
            if (hargaInput) hargaInput.value = harga;
            if (statusSelect) {
                if (rawStatus === 'perbaikan') {
                    statusSelect.value = 'Perbaikan';
                } else if (rawStatus === 'tersewa' || rawStatus === 'disewa') {
                    statusSelect.value = 'Tersewa';
                } else {
                    statusSelect.value = 'Tersedia';
                }
            }
            if (deskripsiTextarea) deskripsiTextarea.value = deskripsi;
            if (fotoInput) fotoInput.value = '';

            existingPhotoSnapshot = fotoUrl;
            clearFotoError();
            if (fotoUrl) {
                setPreviewImage(fotoUrl, 'Foto unit saat ini (pilih file baru untuk mengganti)', false);
            } else {
                setPreviewImage('', defaultMetaText, false);
            }

            if (formModeTitle) formModeTitle.textContent = 'Edit Unit Kamera';
            if (formModeBadge) {
                formModeBadge.textContent = 'Mode Edit';
                formModeBadge.classList.add('mode-edit');
            }
            if (submitBtn) submitBtn.textContent = 'Simpan Perubahan';
            if (cancelEditBtn) cancelEditBtn.style.display = 'inline-block';

            unitItems.forEach(function (item) {
                item.classList.toggle('is-editing', item.getAttribute('data-id') === id);
            });

            if (formCard) {
                formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    if (cancelEditBtn) {
        cancelEditBtn.addEventListener('click', resetToCreateMode);
    }

    if (addNewModeBtn && addNewModeBtn.tagName === 'BUTTON') {
        addNewModeBtn.addEventListener('click', function () {
            resetToCreateMode();
            if (formCard) {
                formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }

    [namaInput, merekInput, hargaInput, statusSelect, deskripsiTextarea].forEach(function (field) {
        if (!field) return;
        field.addEventListener('input', function () {
            field.classList.remove('is-invalid');
        });
        field.addEventListener('change', function () {
            field.classList.remove('is-invalid');
        });
    });

    function applyUnitFilter() {
        const keyword = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const statusVal = statusFilter ? statusFilter.value.trim().toLowerCase() : '';
        let visibleCount = 0;

        unitItems.forEach(function (item) {
            const nama = item.getAttribute('data-nama') || '';
            const merek = item.getAttribute('data-merek') || '';
            const spec = item.getAttribute('data-spec') || '';
            const status = item.getAttribute('data-status') || '';

            const matchesKeyword = !keyword || nama.includes(keyword) || merek.includes(keyword) || spec.includes(keyword);
            const matchesStatus = !statusVal || status === statusVal;
            const isVisible = matchesKeyword && matchesStatus;

            item.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        if (unitCountBadge) {
            unitCountBadge.textContent = visibleCount + ' Unit';
        }
        if (unitFilterEmpty && unitItems.length > 0) {
            unitFilterEmpty.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyUnitFilter);
    }
    if (statusFilter) {
        statusFilter.addEventListener('change', applyUnitFilter);
    }
});
</script>
@endsection
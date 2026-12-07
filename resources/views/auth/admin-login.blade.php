@extends('layouts.app')

@section('title', 'Login Admin / Owner - Digicam Padang')

@section('content')
<style>
    /* ============================================================
       ADMIN / OWNER LOGIN — THEME PINK & CREAM (DIGICAM PADANG)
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
        --dc-border: rgba(255, 127, 162, 0.25);
        --dc-border-focus: #FF7FA2;
        --dc-error: #C93B4B;
        --dc-error-bg: #FFF0F2;
        --dc-error-border: rgba(201, 59, 75, 0.35);
        --dc-success: #2D8A5F;
        --dc-success-bg: #EEF9F3;
        --dc-success-border: rgba(45, 138, 95, 0.3);
        --dc-shadow: 0 14px 40px rgba(74, 53, 48, 0.1);
    }

    .admin-auth-page {
        margin-top: var(--navbar-height, 72px);
        min-height: calc(100vh - var(--navbar-height, 72px));
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 48px 20px;
        background: linear-gradient(135deg, #FDFBF7 0%, #FEE5EC 52%, #FCE8EE 100%);
        font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .admin-auth-card {
        width: 100%;
        max-width: 450px;
        background: var(--dc-blush-card);
        border: 1.5px solid var(--dc-border);
        border-radius: 24px;
        padding: 40px 36px;
        box-shadow: var(--dc-shadow);
        position: relative;
        overflow: hidden;
    }

    .admin-auth-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
        background: linear-gradient(90deg, #FFB6C1, #FF7FA2, #E8658B);
    }

    .admin-auth-header {
        text-align: center;
        margin-bottom: 28px;
    }

    .admin-auth-logo-wrap {
        width: 74px;
        height: 74px;
        margin: 0 auto 14px;
        border-radius: 50%;
        padding: 3px;
        background: linear-gradient(135deg, #FFB6C1, #FF7FA2);
        box-shadow: 0 6px 18px rgba(255, 127, 162, 0.28);
    }

    .admin-auth-logo {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        background: var(--dc-cream-bg);
        display: block;
    }

    .admin-role-pill {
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
        letter-spacing: 0.04em;
        text-transform: uppercase;
        margin-bottom: 12px;
    }

    .admin-auth-title {
        font-size: 1.55rem;
        font-weight: 800;
        color: var(--dc-text-heading);
        margin-bottom: 6px;
        line-height: 1.25;
    }

    .admin-auth-subtitle {
        font-size: 0.88rem;
        color: var(--dc-text-muted);
        line-height: 1.6;
        margin: 0;
    }

    /* Alert Boxes */
    .admin-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px 15px;
        border-radius: 12px;
        font-size: 0.85rem;
        line-height: 1.5;
        margin-bottom: 20px;
    }

    .admin-alert-error {
        background: var(--dc-error-bg);
        border: 1px solid var(--dc-error-border);
        color: var(--dc-error);
    }

    .admin-alert-success {
        background: var(--dc-success-bg);
        border: 1px solid var(--dc-success-border);
        color: var(--dc-success);
    }

    .admin-alert-icon {
        flex-shrink: 0;
        margin-top: 2px;
    }

    .admin-alert-list {
        margin: 4px 0 0 16px;
        padding: 0;
    }

    .admin-alert-list li {
        margin-bottom: 2px;
    }

    /* Form Controls */
    .admin-form-group {
        margin-bottom: 18px;
    }

    .admin-form-label {
        display: block;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--dc-text-heading);
        margin-bottom: 7px;
    }

    .admin-required {
        color: var(--dc-error);
        font-weight: 700;
        margin-left: 2px;
    }

    .admin-input-box {
        position: relative;
        display: flex;
        align-items: center;
        width: 100%;
    }

    .admin-input-icon {
        position: absolute;
        left: 14px;
        color: var(--dc-text-muted);
        display: inline-flex;
        align-items: center;
        pointer-events: none;
        transition: color 0.25s ease;
    }

    .admin-form-input {
        width: 100%;
        padding: 12px 16px 12px 42px;
        background: #FFFFFF;
        border: 1.5px solid var(--dc-border);
        border-radius: 12px;
        color: var(--dc-text-body);
        font-size: 0.92rem;
        font-family: inherit;
        transition: border-color 0.25s ease, box-shadow 0.25s ease, background 0.25s ease;
        outline: none;
    }

    .admin-form-input.has-toggle {
        padding-right: 46px;
    }

    .admin-form-input::placeholder {
        color: #B4A099;
    }

    .admin-form-input:focus {
        border-color: var(--dc-border-focus);
        box-shadow: 0 0 0 3.5px rgba(255, 127, 162, 0.18);
        background: #FFFFFF;
    }

    .admin-input-box:focus-within .admin-input-icon {
        color: var(--dc-pink-hover);
    }

    .admin-form-input.is-invalid {
        border-color: var(--dc-error);
        background: #FFF9FA;
    }

    .admin-form-input.is-invalid:focus {
        box-shadow: 0 0 0 3.5px rgba(201, 59, 75, 0.14);
    }

    .admin-toggle-password {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        cursor: pointer;
        padding: 6px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--dc-text-muted);
        transition: color 0.2s ease, background 0.2s ease;
    }

    .admin-toggle-password:hover {
        color: var(--dc-pink-hover);
        background: rgba(255, 127, 162, 0.1);
    }

    .admin-toggle-password:focus-visible {
        outline: 2px solid var(--dc-pink-accent);
        outline-offset: 1px;
    }

    .admin-toggle-password svg {
        width: 20px;
        height: 20px;
        display: block;
    }

    .admin-field-error {
        font-size: 0.8rem;
        color: var(--dc-error);
        font-weight: 500;
        margin-top: 6px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .admin-remember-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 4px;
        margin-bottom: 22px;
        font-size: 0.84rem;
        color: var(--dc-text-muted);
    }

    .admin-checkbox-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        user-select: none;
    }

    .admin-checkbox-label input[type="checkbox"] {
        width: 16px;
        height: 16px;
        accent-color: var(--dc-pink-accent);
        cursor: pointer;
    }

    .admin-submit-btn {
        width: 100%;
        padding: 13px 20px;
        border: none;
        border-radius: 9999px;
        background: linear-gradient(135deg, #FF7FA2 0%, #E8658B 100%);
        color: #FFFFFF;
        font-family: inherit;
        font-size: 0.95rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 6px 20px rgba(255, 127, 162, 0.35);
        transition: transform 0.25s ease, box-shadow 0.25s ease, opacity 0.25s ease;
    }

    .admin-submit-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 26px rgba(232, 101, 139, 0.42);
    }

    .admin-submit-btn:active {
        transform: translateY(0);
    }

    .admin-submit-btn:disabled {
        opacity: 0.7;
        cursor: not-allowed;
        transform: none;
    }

    .admin-auth-footer {
        margin-top: 24px;
        padding-top: 18px;
        border-top: 1px solid var(--dc-border);
        text-align: center;
        font-size: 0.84rem;
        color: var(--dc-text-muted);
    }

    .admin-auth-footer a {
        color: var(--dc-pink-hover);
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .admin-auth-footer a:hover {
        text-decoration: underline;
    }

    @media (max-width: 480px) {
        .admin-auth-card {
            padding: 32px 22px;
            border-radius: 20px;
        }
        .admin-auth-title {
            font-size: 1.35rem;
        }
    }
</style>

@php
    $loginAction = \Illuminate\Support\Facades\Route::has('admin.login')
        ? route('admin.login')
        : url('/admin/login');
@endphp

<section class="admin-auth-page">
    <div class="admin-auth-card">
        <div class="admin-auth-header">
            <div class="admin-auth-logo-wrap">
                <img src="{{ asset('images/logo-grent.png') }}"
                     alt="Logo Digicam Padang"
                     class="admin-auth-logo"
                     onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'">
            </div>
            <span class="admin-role-pill">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                Portal Admin &amp; Owner
            </span>
            <h1 class="admin-auth-title">Login Pengelola</h1>
            <p class="admin-auth-subtitle">Masuk menggunakan akun Admin atau Owner untuk mengelola unit kamera &amp; penyewaan Digicam Padang.</p>
        </div>

        {{-- Alert Session Error --}}
        @if (session('error'))
            <div class="admin-alert admin-alert-error" role="alert">
                <svg class="admin-alert-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        {{-- Alert Session Success --}}
        @if (session('success'))
            <div class="admin-alert admin-alert-success" role="status">
                <svg class="admin-alert-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        {{-- Alert Validasi Global --}}
        @if ($errors->any())
            <div class="admin-alert admin-alert-error" role="alert">
                <svg class="admin-alert-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
                <div>
                    <strong>Gagal masuk.</strong> Periksa kembali data berikut:
                    <ul class="admin-alert-list">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form id="adminLoginForm" method="POST" action="{{ $loginAction }}" novalidate>
            @csrf

            {{-- Username / Email --}}
            <div class="admin-form-group">
                <label for="adminIdentity" class="admin-form-label">
                    Username / Email <span class="admin-required">*</span>
                </label>
                <div class="admin-input-box">
                    <span class="admin-input-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </span>
                    <input type="text"
                           id="adminIdentity"
                           name="email"
                           value="{{ old('email', old('username')) }}"
                           class="admin-form-input @if($errors->has('email') || $errors->has('username') || $errors->has('login')) is-invalid @endif"
                           placeholder="Masukkan username atau email"
                           autocomplete="username"
                           required
                           autofocus>
                </div>
                @error('email')
                    <div class="admin-field-error">{{ $message }}</div>
                @enderror
                @error('username')
                    <div class="admin-field-error">{{ $message }}</div>
                @enderror
                @error('login')
                    <div class="admin-field-error">{{ $message }}</div>
                @enderror
            </div>

            {{-- Password + Toggle Show/Hide --}}
            <div class="admin-form-group">
                <label for="adminPassword" class="admin-form-label">
                    Password <span class="admin-required">*</span>
                </label>
                <div class="admin-input-box">
                    <span class="admin-input-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </span>
                    <input type="password"
                           id="adminPassword"
                           name="password"
                           class="admin-form-input has-toggle @error('password') is-invalid @enderror"
                           placeholder="Masukkan password Anda"
                           autocomplete="current-password"
                           required>
                    <button type="button"
                            id="toggleAdminPasswordBtn"
                            class="admin-toggle-password"
                            aria-label="Tampilkan password"
                            aria-pressed="false"
                            title="Tampilkan / Sembunyikan Password">
                        <svg class="icon-eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                            <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                        <svg class="icon-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
                @error('password')
                    <div class="admin-field-error">{{ $message }}</div>
                @enderror
            </div>

            {{-- Remember Me --}}
            <div class="admin-remember-row">
                <label class="admin-checkbox-label">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    <span>Ingat sesi login saya</span>
                </label>
            </div>

            {{-- Submit Button --}}
            <button type="submit" id="adminSubmitBtn" class="admin-submit-btn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                    <polyline points="10 17 15 12 10 7"></polyline>
                    <line x1="15" y1="12" x2="3" y2="12"></line>
                </svg>
                <span id="adminSubmitText">Masuk ke Panel Admin / Owner</span>
            </button>
        </form>

        <div class="admin-auth-footer">
            <a href="{{ \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/') }}">
                &larr; Kembali ke Beranda Digicam Padang
            </a>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const passwordInput = document.getElementById('adminPassword');
    const toggleBtn = document.getElementById('toggleAdminPasswordBtn');
    const loginForm = document.getElementById('adminLoginForm');
    const submitBtn = document.getElementById('adminSubmitBtn');
    const submitText = document.getElementById('adminSubmitText');
    const identityInput = document.getElementById('adminIdentity');

    // Toggle Show / Hide Password
    if (passwordInput && toggleBtn) {
        const iconClosed = toggleBtn.querySelector('.icon-eye-closed');
        const iconOpen = toggleBtn.querySelector('.icon-eye-open');

        toggleBtn.addEventListener('click', function () {
            const isHidden = passwordInput.type === 'password';

            if (isHidden) {
                passwordInput.type = 'text';
                if (iconClosed) iconClosed.style.display = 'none';
                if (iconOpen) iconOpen.style.display = 'block';
                toggleBtn.setAttribute('aria-pressed', 'true');
                toggleBtn.setAttribute('aria-label', 'Sembunyikan password');
            } else {
                passwordInput.type = 'password';
                if (iconClosed) iconClosed.style.display = 'block';
                if (iconOpen) iconOpen.style.display = 'none';
                toggleBtn.setAttribute('aria-pressed', 'false');
                toggleBtn.setAttribute('aria-label', 'Tampilkan password');
            }

            passwordInput.focus();
        });
    }

    // Hilangkan highlight error saat user mulai mengetik ulang
    [identityInput, passwordInput].forEach(function (inputEl) {
        if (!inputEl) return;
        inputEl.addEventListener('input', function () {
            inputEl.classList.remove('is-invalid');
        });
    });

    // Feedback loading saat submit (tetap validasi HTML5 standar)
    if (loginForm && submitBtn && submitText) {
        loginForm.addEventListener('submit', function (event) {
            if (!loginForm.checkValidity()) {
                event.preventDefault();
                loginForm.reportValidity();
                return;
            }
            submitBtn.disabled = true;
            submitText.textContent = 'Memproses...';
        });
    }
});
</script>
@endsection

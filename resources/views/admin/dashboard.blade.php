@extends('layouts.app')

@section('title', 'Dashboard Admin - Digicam Padang')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">

@php
    $totalCam      = $totalKamera ?? \App\Models\Camera::count();
    $camTersedia   = $kameraTersedia ?? \App\Models\Camera::where('status', 'Tersedia')->count();
    $camPerbaikan  = $kameraPerbaikan ?? \App\Models\Camera::where('status', 'Perbaikan')->count();
    $camTersewa    = $kameraTersewa ?? \App\Models\Camera::whereIn('status', ['Tersewa', 'disewa'])->count();
    $pendingVerif  = $menungguVerif ?? \App\Models\Booking::where('status_booking', 'Menunggu Verifikasi')->count();
    $activeRental  = $disetujuiAktif ?? \App\Models\Booking::whereIn('status_booking', ['Disetujui', 'Aktif'])->count();
    $rekap         = $rekapBulanIni ?? \App\Models\Booking::hitungRekapBulanan();
    $antrean       = $antreanTerbaru ?? collect();
@endphp

<section class="adm-page">
    <div class="container">

        {{-- Top Navigation Bar Admin (Pink & Cream) --}}
        <div class="adm-topbar">
            <div class="adm-topbar-brand">
                <span class="adm-eyebrow">🌸 Panel Admin · Digicam Padang</span>
                <h1 class="adm-title">🖥️ Dashboard Admin</h1>
                <p class="adm-subtitle">
                    Selamat datang, <strong>{{ Auth::user()->name }}</strong>! Kelola unit kamera, status ketersediaan, dan verifikasi transaksi masuk di sini.
                </p>
            </div>

            <nav class="adm-nav-pills" aria-label="Navigasi Admin">
                <a href="{{ route('admin.dashboard') }}" class="adm-nav-pill active">
                    🖥️ Dashboard
                </a>
                <a href="{{ route('admin.cameras.index') }}" class="adm-nav-pill">
                    📷 Kelola Unit Kamera
                </a>
                <a href="{{ route('admin.transactions.index') }}" class="adm-nav-pill">
                    📋 Transaksi Masuk
                    @if($pendingVerif > 0)
                        <span style="background:#FF7FA2;color:#fff;font-size:.7rem;padding:1px 7px;border-radius:999px;font-weight:700;">{{ $pendingVerif }}</span>
                    @endif
                </a>
                <a href="{{ route('katalog') }}" class="adm-nav-pill">
                    🌐 Katalog Publik
                </a>
                <form method="POST" action="{{ route('admin.logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="adm-nav-pill adm-nav-pill-logout">
                        🚪 Keluar
                    </button>
                </form>
            </nav>
        </div>

        {{-- KPI Cards --}}
        <div class="adm-stats-grid">
            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Total Unit Kamera</div>
                    <div class="adm-stat-value">{{ $totalCam }}</div>
                    <div style="font-size:.76rem;color:var(--adm-muted);margin-top:4px;">
                        ✅ {{ $camTersedia }} Tersedia · 🔧 {{ $camPerbaikan }} Perbaikan · 📷 {{ $camTersewa }} Tersewa
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">📷</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Menunggu Verifikasi</div>
                    <div class="adm-stat-value" style="color:#B45309;">{{ $pendingVerif }}</div>
                    <div style="font-size:.76rem;color:var(--adm-muted);margin-top:4px;">
                        Booking baru perlu ditinjau Admin
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">⏳</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Disetujui / Aktif</div>
                    <div class="adm-stat-value" style="color:#BE185D;">{{ $activeRental }}</div>
                    <div style="font-size:.76rem;color:var(--adm-muted);margin-top:4px;">
                        Jadwal unit terkunci real-time
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">🛡️</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Rekap Bulan Ini</div>
                    <div class="adm-stat-value" style="color:#15803D;font-size:1.35rem;">
                        Rp {{ number_format($rekap['total_pendapatan'] ?? 0, 0, ',', '.') }}
                    </div>
                    <div style="font-size:.76rem;color:var(--adm-muted);margin-top:4px;">
                        {{ $rekap['total_transaksi'] ?? 0 }} transaksi valid bulan {{ now('Asia/Jakarta')->translatedFormat('F') }}
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">💳</div>
            </div>
        </div>

        {{-- Shortcut Modules (US-2002 & US-2003) --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;margin-bottom:24px;">
            <div class="adm-table-card" style="padding:24px;display:flex;flex-direction:column;justify-content:space-between;gap:14px;">
                <div>
                    <span class="adm-eyebrow">US-2002 · Manajemen Inventaris</span>
                    <h3 style="margin:6px 0 8px;color:var(--adm-heading);font-size:1.15rem;">📷 Kelola Data Unit Kamera</h3>
                    <p style="margin:0;color:var(--adm-muted);font-size:.87rem;line-height:1.6;">
                        Tambah unit kamera baru beserta foto produk, edit tarif, ubah status unit (<strong>Tersedia / Perbaikan / Tersewa</strong>), serta proteksi penghapusan unit yang masih aktif.
                    </p>
                </div>
                <div>
                    <a href="{{ route('admin.cameras.index') }}" class="adm-btn-verify" style="text-decoration:none;">
                        Buka Kelola Kamera &rarr;
                    </a>
                </div>
            </div>

            <div class="adm-table-card" style="padding:24px;display:flex;flex-direction:column;justify-content:space-between;gap:14px;">
                <div>
                    <span class="adm-eyebrow">US-2003 · Verifikasi Penyewaan</span>
                    <h3 style="margin:6px 0 8px;color:var(--adm-heading);font-size:1.15rem;">📋 Kelola & Verifikasi Transaksi</h3>
                    <p style="margin:0;color:var(--adm-muted);font-size:.87rem;line-height:1.6;">
                        Periksa booking masuk beserta detail pembayaran, lalu ubah status menjadi <strong>Disetujui</strong>, <strong>Ditolak</strong> (dengan alasan wajib), atau <strong>Selesai</strong>.
                    </p>
                </div>
                <div>
                    <a href="{{ route('admin.transactions.index') }}" class="adm-btn-verify" style="text-decoration:none;">
                        Buka Daftar Transaksi &rarr;
                    </a>
                </div>
            </div>
        </div>

        {{-- Antrean Booking Menunggu Verifikasi --}}
        <div class="adm-table-card">
            <div class="adm-table-header">
                <h3>⏳ Antrean Booking Menunggu Verifikasi</h3>
                <a href="{{ route('admin.transactions.index') }}" class="adm-nav-pill" style="font-size:.78rem;padding:6px 14px;">
                    Lihat Semua Transaksi &rarr;
                </a>
            </div>

            @if($antrean->isEmpty())
                <div class="adm-empty-state" style="padding:36px 20px;">
                    <div class="adm-empty-state-icon">🎀</div>
                    <h4>Semua Booking Sudah Diverifikasi</h4>
                    <p>Tidak ada transaksi berstatus Menunggu Verifikasi saat ini.</p>
                </div>
            @else
                <div class="adm-table-scroll">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th>Kode Booking</th>
                                <th>Penyewa</th>
                                <th>Unit Kamera</th>
                                <th>Jadwal Sewa</th>
                                <th>Estimasi Biaya</th>
                                <th style="text-align:center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($antrean as $item)
                                <tr>
                                    <td><span class="adm-kode-badge">{{ $item->kode_booking }}</span></td>
                                    <td>
                                        <div class="adm-primary-text">{{ $item->user->name ?? 'Penyewa' }}</div>
                                        <div class="adm-secondary-text">{{ $item->user->no_whatsapp ?? '-' }}</div>
                                    </td>
                                    <td><div class="adm-primary-text">📷 {{ $item->unit->nama ?? ('Unit #' . $item->unit_id) }}</div></td>
                                    <td>
                                        <div class="adm-secondary-text">
                                            {{ \Carbon\Carbon::parse($item->mulai_at)->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                            <br>s/d {{ \Carbon\Carbon::parse($item->selesai_at)->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                        </div>
                                    </td>
                                    <td><span class="adm-amount">Rp {{ number_format((int) $item->estimasi_harga, 0, ',', '.') }}</span></td>
                                    <td style="text-align:center;">
                                        <a href="{{ route('admin.transactions.index') }}" class="adm-btn-verify" style="text-decoration:none;">
                                            🛡️ Proses Verifikasi
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>
</section>
@endsection

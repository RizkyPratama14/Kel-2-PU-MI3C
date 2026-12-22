@extends('layouts.app')

@section('title', 'Dashboard Admin - Digicam Padang')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">

@php
    $now           = now('Asia/Jakarta');
    $bulan         = $bulan ?? $now->month;
    $tahun         = $tahun ?? $now->year;
    $periodeLabel  = $periodeLabel ?? $now->translatedFormat('F Y');
    $totalCam      = $totalKamera ?? \App\Models\Camera::count();
    $camTersedia   = $kameraTersedia ?? \App\Models\Camera::where('status', 'Tersedia')->count();
    $camPerbaikan  = $kameraPerbaikan ?? \App\Models\Camera::where('status', 'Perbaikan')->count();
    $camTersewa    = $kameraTersewa ?? \App\Models\Camera::whereIn('status', ['Tersewa', 'disewa'])->count();
    $pendingVerif  = $menungguVerif ?? \App\Models\Booking::where('status_booking', 'Menunggu Verifikasi')->count();
    $activeRental  = $disetujuiAktif ?? \App\Models\Booking::whereIn('status_booking', ['Disetujui', 'Aktif'])->count();
    $rekap         = $rekapBulanan ?? $rekapBulanIni ?? \App\Models\Booking::hitungRekapBulanan($bulan, $tahun);
    $antrean       = $antreanTerbaru ?? collect();
    $monthlySeries = $monthlySeries ?? [];
    $perKamera     = $perKamera ?? ($rekap['per_kamera'] ?? []);
    $perPenyewa    = $perPenyewa ?? ($rekap['per_penyewa'] ?? []);
    $kameraTerfavorit = $kameraTerfavorit ?? $perKamera;

    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $maxChartTransaksi = max(1, (int) collect($monthlySeries)->max('total_transaksi'));
@endphp

<section class="adm-page">
    <div class="container">

        {{-- Top Navigation Bar Admin (Pink & Cream) --}}
        <div class="adm-topbar">
            <div class="adm-topbar-brand">
                <span class="adm-eyebrow">🌸 Panel Admin · Digicam Padang</span>
                <h1 class="adm-title">🖥️ Dashboard Admin</h1>
                <p class="adm-subtitle">
                    Selamat datang, <strong>{{ Auth::user()->name }}</strong>! Kelola unit kamera, verifikasi transaksi, grafik penyewaan bulanan, rekap penyewa, serta ekspor laporan di sini.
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
                @if(\Illuminate\Support\Facades\Route::has('admin.rekap-transaksi'))
                <a href="{{ route('admin.rekap-transaksi') }}" class="adm-nav-pill">
                    📊 Rekap Transaksi
                </a>
                @endif
                <a href="{{ route('admin.laporan.export-excel', ['periode' => 'bulanan', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                   class="adm-nav-pill"
                   style="background: linear-gradient(135deg, #2D8A5F, #1F6F4A); border-color: #1F6F4A; color: #fff;">
                    📥 Ekspor Excel (.csv)
                </a>
                <a href="{{ route('admin.laporan.export-pdf', ['periode' => 'bulanan', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                   class="adm-nav-pill">
                    📄 Ekspor PDF
                </a>
                <form method="POST" action="{{ route('admin.logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="adm-nav-pill adm-nav-pill-logout">
                        🚪 Keluar
                    </button>
                </form>
            </nav>
        </div>

        {{-- Filter Bulan & Tahun Laporan --}}
        <form method="GET" action="{{ route('admin.dashboard') }}"
              style="background: #fff; border: 1px solid rgba(255,127,162,0.25); border-radius: 16px; padding: 14px 20px; margin-bottom: 20px; display: flex; gap: 12px; flex-wrap: wrap; align-items: end;">
            <div>
                <label for="bulan" style="display: block; font-size: 0.78rem; font-weight: 600; color: var(--adm-muted); margin-bottom: 4px;">Bulan Laporan</label>
                <select id="bulan" name="bulan" style="padding: 9px 14px; border-radius: 10px; border: 1px solid rgba(255,127,162,0.35); background: #fff;">
                    @foreach($namaBulan as $num => $label)
                        <option value="{{ $num }}" @selected((int) $bulan === $num)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tahun" style="display: block; font-size: 0.78rem; font-weight: 600; color: var(--adm-muted); margin-bottom: 4px;">Tahun</label>
                <select id="tahun" name="tahun" style="padding: 9px 14px; border-radius: 10px; border: 1px solid rgba(255,127,162,0.35); background: #fff;">
                    @for($y = $now->year + 1; $y >= 2024; $y--)
                        <option value="{{ $y }}" @selected((int) $tahun === $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <button type="submit" class="btn" style="padding: 10px 20px; border-radius: 10px;">🔍 Terapkan Filter</button>
        </form>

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
                    <div class="adm-stat-label">Rekap {{ $periodeLabel }}</div>
                    <div class="adm-stat-value" style="color:#15803D;font-size:1.35rem;">
                        Rp {{ number_format($rekap['total_pendapatan'] ?? 0, 0, ',', '.') }}
                    </div>
                    <div style="font-size:.76rem;color:var(--adm-muted);margin-top:4px;">
                        {{ $rekap['total_transaksi'] ?? 0 }} transaksi valid · {{ $rekap['total_durasi_jam'] ?? 0 }} jam
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">💳</div>
            </div>
        </div>

        {{-- Grafik Penyewaan Bulanan & Ringkasan Kamera Terfavorit (US-3001) --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 24px;">
            {{-- Grafik Penyewaan Bulanan --}}
            <div style="background: #fff; border: 1px solid rgba(255,127,162,0.22); border-radius: 18px; padding: 22px; box-shadow: 0 6px 22px rgba(74,53,48,0.05);">
                <div style="margin-bottom: 16px;">
                    <h3 style="margin: 0; font-size: 1.05rem; color: var(--adm-heading);">📈 Grafik Penyewaan Bulanan</h3>
                    <p style="margin: 4px 0 0; font-size: 0.8rem; color: var(--adm-muted);">Tren 6 bulan terakhir hingga {{ $periodeLabel }}</p>
                </div>

                <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; align-items: end; height: 180px; padding-top: 14px; border-bottom: 1px solid rgba(255,127,162,0.22);">
                    @foreach($monthlySeries as $bar)
                        @php
                            $heightPct = $bar['total_transaksi'] > 0
                                ? max(14, (int) round(($bar['total_transaksi'] / $maxChartTransaksi) * 100))
                                : 4;
                            $isCurrent = ((int) $bar['bulan'] === (int) $bulan && (int) $bar['tahun'] === (int) $tahun);
                        @endphp
                        <div style="display: flex; flex-direction: column; align-items: center; height: 100%; justify-content: flex-end; gap: 6px;">
                            <span style="font-size: 0.72rem; font-weight: 700; color: {{ $isCurrent ? '#BE185D' : 'var(--adm-muted)' }};">
                                {{ $bar['total_transaksi'] }}x
                            </span>
                            <div title="{{ $bar['label'] }}: {{ $bar['total_transaksi'] }} transaksi (Rp {{ number_format($bar['total_pendapatan'], 0, ',', '.') }})"
                                 style="width: 100%; max-width: 42px; height: {{ $heightPct }}%; border-radius: 10px 10px 4px 4px; background: {{ $isCurrent ? 'linear-gradient(180deg, #FF7FA2, #E8658B)' : 'rgba(255, 127, 162, 0.35)' }}; transition: all 0.25s;"></div>
                        </div>
                    @endforeach
                </div>
                <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; margin-top: 8px; text-align: center;">
                    @foreach($monthlySeries as $bar)
                        <div>
                            <div style="font-size: 0.74rem; font-weight: 600; color: var(--adm-heading);">{{ $bar['label'] }}</div>
                            <div style="font-size: 0.68rem; color: var(--adm-muted);">Rp {{ number_format($bar['total_pendapatan'] / 1000, 0, ',', '.') }}rb</div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Ringkasan Kamera Terfavorit --}}
            <div style="background: #fff; border: 1px solid rgba(255,127,162,0.22); border-radius: 18px; padding: 22px; box-shadow: 0 6px 22px rgba(74,53,48,0.05);">
                <h3 style="margin: 0 0 4px; font-size: 1.05rem; color: var(--adm-heading);">🏆 Ringkasan Kamera Terfavorit</h3>
                <p style="margin: 0 0 14px; font-size: 0.8rem; color: var(--adm-muted);">Peringkat unit dengan jumlah penyewaan terbanyak</p>

                @forelse($kameraTerfavorit as $idx => $fav)
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; border-radius: 12px; background: {{ $idx === 0 ? 'rgba(255,127,162,0.12)' : 'rgba(250,246,237,0.7)' }}; margin-bottom: 8px;">
                        <div>
                            <strong style="color: var(--adm-heading); font-size: 0.9rem;">
                                #{{ $idx + 1 }} {{ $fav['nama_kamera'] }}
                            </strong>
                            <div style="font-size: 0.76rem; color: var(--adm-muted);">
                                {{ $fav['merek'] ?? '-' }} · {{ $fav['total_durasi_jam'] }} jam total
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <span style="display: inline-block; padding: 3px 10px; border-radius: 999px; background: #FF7FA2; color: #fff; font-size: 0.74rem; font-weight: 700;">
                                {{ $fav['jumlah_sewa'] }}x Sewa
                            </span>
                            <div style="font-size: 0.76rem; font-weight: 600; color: #15803D; margin-top: 3px;">
                                Rp {{ number_format($fav['total_pendapatan'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <p style="color: var(--adm-muted); font-size: 0.86rem;">Belum ada transaksi valid untuk menentukan kamera terfavorit.</p>
                @endforelse
            </div>
        </div>

        {{-- US-2005: Pengelompokan Rekap per Penyewa (Perorangan) & Rincian per Unit Kamera --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 24px;">
            {{-- Rekap per Penyewa --}}
            <div class="adm-table-card" style="padding: 22px; overflow-x: auto;">
                <h3 style="margin: 0 0 4px; font-size: 1.05rem; color: var(--adm-heading);">👤 Rekap per Penyewa (Perorangan)</h3>
                <p style="margin: 0 0 14px; font-size: 0.8rem; color: var(--adm-muted);">Periode {{ $periodeLabel }}</p>

                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Penyewa</th>
                            <th>Sewa</th>
                            <th>Durasi</th>
                            <th style="text-align: right;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($perPenyewa as $p)
                            <tr>
                                <td>
                                    <div class="adm-primary-text">{{ $p['nama_penyewa'] }}</div>
                                    <div class="adm-secondary-text">{{ implode(', ', $p['unit_disewa'] ?? []) ?: '-' }}</div>
                                </td>
                                <td>{{ $p['jumlah_sewa'] }}x</td>
                                <td>{{ $p['total_durasi_jam'] }} jam</td>
                                <td style="text-align: right;"><span class="adm-amount">Rp {{ number_format($p['total_pendapatan'], 0, ',', '.') }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--adm-muted); padding: 18px;">
                                    Belum ada transaksi penyewa pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Rincian per Unit Kamera --}}
            <div class="adm-table-card" style="padding: 22px; overflow-x: auto;">
                <h3 style="margin: 0 0 4px; font-size: 1.05rem; color: var(--adm-heading);">📷 Rincian per Unit Kamera</h3>
                <p style="margin: 0 0 14px; font-size: 0.8rem; color: var(--adm-muted);">Periode {{ $periodeLabel }}</p>

                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Unit Kamera</th>
                            <th>Sewa</th>
                            <th>Durasi</th>
                            <th style="text-align: right;">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($perKamera as $k)
                            <tr>
                                <td>
                                    <div class="adm-primary-text">{{ $k['nama_kamera'] }}</div>
                                    <div class="adm-secondary-text">{{ $k['merek'] ?? '-' }}</div>
                                </td>
                                <td>{{ $k['jumlah_sewa'] }}x</td>
                                <td>{{ $k['total_durasi_jam'] }} jam</td>
                                <td style="text-align: right;"><span class="adm-amount">Rp {{ number_format($k['total_pendapatan'], 0, ',', '.') }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--adm-muted); padding: 18px;">
                                    Belum ada penyewaan unit kamera pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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

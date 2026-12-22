@extends('layouts.app')

@section('title', 'Dashboard Admin - Digicam Padang')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">

@php
    $now              = now('Asia/Jakarta');
    $bulan            = $bulan ?? $now->month;
    $tahun            = $tahun ?? $now->year;
    $periodeLabel     = $periodeLabel ?? $now->translatedFormat('F Y');
    $totalCam         = $totalKamera ?? \App\Models\Camera::count();
    $camTersedia      = $kameraTersedia ?? \App\Models\Camera::where('status', 'Tersedia')->count();
    $camPerbaikan     = $kameraPerbaikan ?? \App\Models\Camera::where('status', 'Perbaikan')->count();
    $camTersewa       = $kameraTersewa ?? \App\Models\Camera::whereIn('status', ['Tersewa', 'disewa'])->count();
    $pendingVerif     = $menungguVerif ?? \App\Models\Booking::where('status_booking', 'Menunggu Verifikasi')->count();
    $activeRental     = $disetujuiAktif ?? \App\Models\Booking::whereIn('status_booking', ['Disetujui', 'Aktif'])->count();
    $rekap            = $rekapBulanan ?? $rekapBulanIni ?? \App\Models\Booking::hitungRekapBulanan($bulan, $tahun);
    $antrean          = $antreanTerbaru ?? collect();
    $monthlySeries    = $monthlySeries ?? [];
    $chartMode        = $chartMode ?? 'tahunan';
    $yearlySeries     = $yearlySeries ?? ($ringkasanPeriode['tahunan']['breakdown_bulanan'] ?? []);
    $activeSeries     = $chartMode === 'rolling12' ? $monthlySeries : $yearlySeries;
    if (empty($activeSeries)) {
        $activeSeries = $monthlySeries;
    }
    $perKamera        = $perKamera ?? ($rekap['per_kamera'] ?? []);
    $perPenyewa       = $perPenyewa ?? ($rekap['per_penyewa'] ?? []);
    $kameraTerfavorit = $kameraTerfavorit ?? $perKamera;

    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $maxChartTransaksi = max(1, (int) collect($activeSeries)->max('total_transaksi'));
    $topFavorite = $kameraTerfavorit[0] ?? null;
    $maxFavoriteCount = max(1, (int) ($topFavorite['jumlah_sewa'] ?? 1));
    $totalTahunanTransaksi = (int) ($ringkasanPeriode['tahunan']['total_transaksi'] ?? ($rekap['total_transaksi'] ?? 0));
    $totalTahunanPendapatan = (int) ($ringkasanPeriode['tahunan']['total_pendapatan'] ?? ($rekap['total_pendapatan'] ?? 0));
    $chartPointCount = max(1, count($activeSeries));
@endphp

<section class="adm-page">
    <div class="container">

        {{-- Top Navigation Bar Admin (Pink & Cream) --}}
        <div class="adm-topbar">
            <div class="adm-topbar-brand">
                <span class="adm-eyebrow">🌸 Panel Admin · Digicam Padang</span>
                <h1 class="adm-title">🖥️ Dashboard Admin</h1>
                <p class="adm-subtitle">
                    Selamat datang, <strong>{{ Auth::user()->name }}</strong>! Kelola unit kamera, verifikasi transaksi, grafik penyewaan bulanan, kamera terfavorit, rekap penyewa, serta kritik &amp; saran di sini.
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
                <a href="{{ route('admin.ulasan.index') }}" class="adm-nav-pill">
                    💬 Kritik &amp; Saran
                </a>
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

        {{-- Filter Bulan, Tahun & Periode Grafik Laporan --}}
        <div class="own-filter-card">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="own-filter-form">
                <div class="own-filter-field">
                    <label for="bulan">Bulan Laporan</label>
                    <select id="bulan" name="bulan" class="adm-filter-select">
                        @foreach($namaBulan as $num => $label)
                            <option value="{{ $num }}" @selected((int) $bulan === $num)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="own-filter-field">
                    <label for="tahun">Tahun</label>
                    <select id="tahun" name="tahun" class="adm-filter-select">
                        @for($y = $now->year + 1; $y >= 2024; $y--)
                            <option value="{{ $y }}" @selected((int) $tahun === $y)>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div class="own-filter-field" style="min-width: 220px;">
                    <label for="chart_mode">Periode Grafik</label>
                    <select id="chart_mode" name="chart_mode" class="adm-filter-select">
                        <option value="tahunan" @selected($chartMode === 'tahunan')>Januari – Desember ({{ $tahun }})</option>
                        <option value="rolling12" @selected($chartMode === 'rolling12')>12 Bulan Terakhir (s/d {{ $periodeLabel }})</option>
                    </select>
                </div>

                <button type="submit" class="own-btn-primary">🔍 Terapkan Filter</button>

                @if((int) $bulan !== $now->month || (int) $tahun !== $now->year || $chartMode !== 'tahunan')
                    <a href="{{ route('admin.dashboard') }}" class="own-btn-secondary">↺ Reset</a>
                @endif
            </form>
        </div>

        {{-- KPI Cards --}}
        <div class="adm-stats-grid">
            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Total Unit Kamera</div>
                    <div class="adm-stat-value">{{ $totalCam }}</div>
                    <div class="adm-secondary-text" style="margin-top:4px;">
                        ✅ {{ $camTersedia }} Tersedia · 🔧 {{ $camPerbaikan }} Perbaikan · 📷 {{ $camTersewa }} Tersewa
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">📷</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Menunggu Verifikasi</div>
                    <div class="adm-stat-value" style="color:#B45309;">{{ $pendingVerif }}</div>
                    <div class="adm-secondary-text" style="margin-top:4px;">
                        Booking baru perlu ditinjau Admin
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">⏳</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Disetujui / Aktif</div>
                    <div class="adm-stat-value" style="color:#BE185D;">{{ $activeRental }}</div>
                    <div class="adm-secondary-text" style="margin-top:4px;">
                        {{ $camTersewa }} kamera sedang disewa · Jadwal terkunci
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">🛡️</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Total Transaksi &amp; Pendapatan</div>
                    <div class="adm-stat-value" style="color:#15803D;font-size:1.3rem;">
                        Rp {{ number_format($rekap['total_pendapatan'] ?? 0, 0, ',', '.') }}
                    </div>
                    <div class="adm-secondary-text" style="margin-top:4px;">
                        {{ $rekap['total_transaksi'] ?? 0 }} transaksi ({{ $periodeLabel }}) · Tahun {{ $tahun }}: <strong>{{ $totalTahunanTransaksi }}x</strong>
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">💳</div>
            </div>
        </div>

        {{-- Grafik Penyewaan Bulanan Interaktif & Kamera Paling Sering Disewa (US-3001) --}}
        <div class="own-dashboard-grid" style="margin-bottom: 24px;">
            {{-- Grafik Penyewaan Bulanan --}}
            <div class="own-panel-card">
                <div class="own-panel-head">
                    <div>
                        <h3 class="own-panel-title">📈 Grafik Penyewaan Bulanan</h3>
                        <p class="own-panel-sub">
                            @if($chartMode === 'rolling12')
                                Tren jumlah penyewaan 12 bulan terakhir hingga {{ $periodeLabel }} (arahkan kursor ke grafik untuk detail)
                            @else
                                Tren jumlah penyewaan Januari – Desember {{ $tahun }} (arahkan kursor ke grafik untuk detail)
                            @endif
                        </p>
                    </div>

                    <div class="own-chart-controls" role="group" aria-label="Pilih tipe grafik">
                        <button type="button" class="own-chart-toggle-btn is-active" data-chart-type="bar">Bar Chart</button>
                        <button type="button" class="own-chart-toggle-btn" data-chart-type="line">Line Chart</button>
                    </div>
                </div>

                <div class="own-chart-stage" id="adminChartStage">
                    {{-- Tooltip Melayang Interaktif --}}
                    <div class="own-chart-tooltip" id="adminChartTooltip" role="status" aria-hidden="true">
                        <div class="own-chart-tooltip-title" id="ttMonth">-</div>
                        <div class="own-chart-tooltip-row">
                            <span>Penyewaan:</span>
                            <strong id="ttCount">0 transaksi</strong>
                        </div>
                        <div class="own-chart-tooltip-row">
                            <span>Total Durasi:</span>
                            <strong id="ttHours">0 jam</strong>
                        </div>
                        <div class="own-chart-tooltip-row">
                            <span>Pendapatan:</span>
                            <strong id="ttRevenue">Rp 0</strong>
                        </div>
                    </div>

                    {{-- Mode 1: Bar Chart --}}
                    <div class="own-bar-scroll" id="adminBarChartView">
                        <div class="own-bar-grid" style="grid-template-columns: repeat({{ $chartPointCount }}, minmax(46px, 1fr));">
                            @foreach($activeSeries as $bar)
                                @php
                                    $barCount = (int) ($bar['total_transaksi'] ?? 0);
                                    $barRev = (int) ($bar['total_pendapatan'] ?? 0);
                                    $barHours = (int) ($bar['total_durasi_jam'] ?? 0);
                                    $heightPct = $barCount > 0
                                        ? max(12, (int) round(($barCount / $maxChartTransaksi) * 100))
                                        : 4;
                                    $isCurrent = ((int) ($bar['bulan'] ?? 0) === (int) $bulan && (int) ($bar['tahun'] ?? 0) === (int) $tahun);
                                    $shortMonth = $bar['short_label'] ?? $bar['label'];
                                    $fullLabel = $bar['label'] ?? $shortMonth;
                                @endphp
                                <div class="own-bar-col {{ $isCurrent ? 'is-current' : '' }}"
                                     tabindex="0"
                                     data-chart-point
                                     data-label="{{ $fullLabel }}"
                                     data-count="{{ $barCount }}"
                                     data-hours="{{ $barHours }}"
                                     data-revenue="Rp {{ number_format($barRev, 0, ',', '.') }}">
                                    <span class="own-bar-value">{{ $barCount }}x</span>
                                    <div class="own-bar-track">
                                        <div class="own-bar-fill {{ $isCurrent ? 'is-current' : '' }}"
                                             style="height: {{ $heightPct }}%;"></div>
                                    </div>
                                    <div class="own-bar-label">{{ $shortMonth }}</div>
                                    <div class="own-bar-rev">{{ $barRev >= 1000 ? 'Rp ' . number_format($barRev / 1000, 0, ',', '.') . 'rb' : 'Rp 0' }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Mode 2: Line Chart (SVG Interaktif) --}}
                    <div class="own-line-wrap" id="adminLineChartView" hidden>
                        @php
                            $svgWidth = 680;
                            $svgHeight = 236;
                            $padLeft = 34;
                            $padRight = 24;
                            $padTop = 24;
                            $padBottom = 42;
                            $plotW = $svgWidth - $padLeft - $padRight;
                            $plotH = $svgHeight - $padTop - $padBottom;
                            $stepX = $chartPointCount > 1 ? $plotW / ($chartPointCount - 1) : 0;

                            $points = [];
                            foreach ($activeSeries as $idx => $item) {
                                $val = (int) ($item['total_transaksi'] ?? 0);
                                $x = $chartPointCount > 1 ? $padLeft + ($idx * $stepX) : ($padLeft + $plotW / 2);
                                $y = $padTop + $plotH - (($val / $maxChartTransaksi) * $plotH);
                                $points[] = [
                                    'x'       => round($x, 1),
                                    'y'       => round($y, 1),
                                    'val'     => $val,
                                    'rev'     => (int) ($item['total_pendapatan'] ?? 0),
                                    'hours'   => (int) ($item['total_durasi_jam'] ?? 0),
                                    'short'   => $item['short_label'] ?? $item['label'],
                                    'label'   => $item['label'] ?? '',
                                    'current' => ((int) ($item['bulan'] ?? 0) === (int) $bulan && (int) ($item['tahun'] ?? 0) === (int) $tahun),
                                ];
                            }
                            $polylineStr = collect($points)->map(fn ($p) => $p['x'] . ',' . $p['y'])->implode(' ');
                            $areaStr = $polylineStr !== ''
                                ? ($points[0]['x'] . ',' . ($padTop + $plotH) . ' ' . $polylineStr . ' ' . $points[count($points) - 1]['x'] . ',' . ($padTop + $plotH))
                                : '';
                        @endphp

                        <svg class="own-line-svg" viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}" role="img" aria-label="Grafik garis penyewaan bulanan">
                            <defs>
                                <linearGradient id="admLineAreaGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#FF7FA2" stop-opacity="0.34"/>
                                    <stop offset="100%" stop-color="#FF7FA2" stop-opacity="0.02"/>
                                </linearGradient>
                            </defs>

                            @for($g = 0; $g <= 4; $g++)
                                @php $gy = round($padTop + ($plotH * $g / 4), 1); @endphp
                                <line x1="{{ $padLeft }}" y1="{{ $gy }}" x2="{{ $svgWidth - $padRight }}" y2="{{ $gy }}"
                                      stroke="rgba(255,127,162,0.22)" stroke-dasharray="4 4"/>
                            @endfor

                            @if($areaStr !== '')
                                <polygon points="{{ $areaStr }}" fill="url(#admLineAreaGrad)"/>
                                <polyline points="{{ $polylineStr }}" fill="none" stroke="#E8658B" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                            @endif

                            @foreach($points as $pt)
                                <circle class="own-line-point"
                                        cx="{{ $pt['x'] }}"
                                        cy="{{ $pt['y'] }}"
                                        r="{{ $pt['current'] ? 6 : 4.5 }}"
                                        fill="{{ $pt['current'] ? '#BE185D' : '#FF7FA2' }}"
                                        stroke="#FFFFFF"
                                        stroke-width="2"
                                        tabindex="0"
                                        data-chart-point
                                        data-label="{{ $pt['label'] }}"
                                        data-count="{{ $pt['val'] }}"
                                        data-hours="{{ $pt['hours'] }}"
                                        data-revenue="Rp {{ number_format($pt['rev'], 0, ',', '.') }}"/>
                                <text x="{{ $pt['x'] }}" y="{{ $svgHeight - 16 }}" text-anchor="middle"
                                      font-size="11" font-weight="{{ $pt['current'] ? '700' : '600' }}"
                                      fill="{{ $pt['current'] ? '#BE185D' : '#8A7268' }}">{{ $pt['short'] }}</text>
                            @endforeach
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Kamera Terfavorit / Kamera Paling Sering Disewa --}}
            <div class="own-panel-card">
                <div class="own-panel-head" style="margin-bottom: 14px;">
                    <div>
                        <h3 class="own-panel-title">🏆 Ringkasan Kamera Terfavorit</h3>
                        <p class="own-panel-sub">Kamera paling sering disewa berdasarkan jumlah penyewaan valid</p>
                    </div>
                </div>

                @if(empty($kameraTerfavorit))
                    <div class="adm-empty-state" style="padding: 34px 16px;">
                        <div class="adm-empty-state-icon">📷</div>
                        <h4>Belum Ada Data Penyewaan</h4>
                        <p>Peringkat kamera terfavorit akan muncul otomatis setelah ada transaksi valid.</p>
                    </div>
                @else
                    <div class="own-fav-list">
                        @foreach($kameraTerfavorit as $idx => $fav)
                            @php
                                $pct = (int) round((($fav['jumlah_sewa'] ?? 0) / $maxFavoriteCount) * 100);
                                $thumbUrl = $fav['foto_url'] ?? asset('images/placeholder.svg');
                            @endphp
                            <div class="own-fav-item {{ $idx === 0 ? 'is-top' : '' }}">
                                <span class="own-fav-rank">#{{ $idx + 1 }}</span>
                                <img src="{{ $thumbUrl }}"
                                     alt="{{ $fav['nama_kamera'] }}"
                                     class="own-fav-thumb"
                                     onerror="this.src='{{ asset('images/placeholder.svg') }}'">

                                <div class="own-fav-info">
                                    <div class="own-fav-name">
                                        #{{ $idx + 1 }} {{ $fav['nama_kamera'] }}
                                    </div>
                                    <div class="own-fav-meta">
                                        {{ $fav['merek'] ?? '-' }} · {{ $fav['total_durasi_jam'] ?? 0 }} jam total
                                    </div>
                                    <div class="own-fav-progress-track" aria-hidden="true">
                                        <div class="own-fav-progress-fill" style="width: {{ max(8, $pct) }}%;"></div>
                                    </div>
                                </div>

                                <div class="own-fav-metrics">
                                    <span class="own-fav-count-badge">{{ $fav['jumlah_sewa'] }}x Sewa</span>
                                    <div class="own-fav-revenue">
                                        Rp {{ number_format($fav['total_pendapatan'] ?? 0, 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- US-2005: Pengelompokan Rekap per Penyewa (Perorangan) & Rincian per Unit Kamera --}}
        <div class="own-two-col-grid" style="margin-bottom: 24px;">
            {{-- Rekap per Penyewa --}}
            <div class="adm-table-card" style="padding: 22px; overflow-x: auto;">
                <h3 style="margin: 0 0 4px; font-size: 1.05rem; color: var(--adm-heading);">👤 Rekap per Penyewa (Perorangan)</h3>
                <p style="margin: 0 0 14px; font-size: 0.8rem; color: var(--adm-muted);">Periode {{ $periodeLabel }}</p>

                <table class="adm-table" style="min-width: 100%;">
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

                <table class="adm-table" style="min-width: 100%;">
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

        {{-- Shortcut Modules (US-2002, US-2003, & US-1007) --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px;margin-bottom:24px;">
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
                    <h3 style="margin:6px 0 8px;color:var(--adm-heading);font-size:1.15rem;">📋 Kelola &amp; Verifikasi Transaksi</h3>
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

            <div class="adm-table-card" style="padding:24px;display:flex;flex-direction:column;justify-content:space-between;gap:14px;">
                <div>
                    <span class="adm-eyebrow">US-1007 · Evaluasi Layanan</span>
                    <h3 style="margin:6px 0 8px;color:var(--adm-heading);font-size:1.15rem;">💬 Daftar Kritik &amp; Saran</h3>
                    <p style="margin:0;color:var(--adm-muted);font-size:.87rem;line-height:1.6;">
                        Pantau kritik dan saran yang dikirim penyewa, cari masukan dengan cepat, urutkan berdasarkan tanggal, serta baca detail lengkapnya.
                    </p>
                </div>
                <div>
                    <a href="{{ route('admin.ulasan.index') }}" class="adm-btn-verify" style="text-decoration:none;">
                        Buka Kritik &amp; Saran &rarr;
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const stage = document.getElementById('adminChartStage');
    const tooltip = document.getElementById('adminChartTooltip');
    const ttMonth = document.getElementById('ttMonth');
    const ttCount = document.getElementById('ttCount');
    const ttHours = document.getElementById('ttHours');
    const ttRevenue = document.getElementById('ttRevenue');
    const barView = document.getElementById('adminBarChartView');
    const lineView = document.getElementById('adminLineChartView');
    const toggleBtns = document.querySelectorAll('[data-chart-type]');

    toggleBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const type = btn.getAttribute('data-chart-type');
            toggleBtns.forEach(b => b.classList.toggle('is-active', b === btn));
            if (barView && lineView) {
                barView.hidden = type !== 'bar';
                lineView.hidden = type !== 'line';
            }
            hideTooltip();
        });
    });

    function showTooltip(el) {
        if (!stage || !tooltip) return;
        const stageRect = stage.getBoundingClientRect();
        const elRect = el.getBoundingClientRect();

        ttMonth.textContent = el.getAttribute('data-label') || '-';
        ttCount.textContent = (el.getAttribute('data-count') || '0') + ' transaksi';
        ttHours.textContent = (el.getAttribute('data-hours') || '0') + ' jam';
        ttRevenue.textContent = el.getAttribute('data-revenue') || 'Rp 0';

        const left = Math.max(92, Math.min(stageRect.width - 92, elRect.left - stageRect.left + (elRect.width / 2)));
        const top = Math.max(76, elRect.top - stageRect.top);

        tooltip.style.left = left + 'px';
        tooltip.style.top = top + 'px';
        tooltip.classList.add('is-visible');
        tooltip.setAttribute('aria-hidden', 'false');
    }

    function hideTooltip() {
        if (!tooltip) return;
        tooltip.classList.remove('is-visible');
        tooltip.setAttribute('aria-hidden', 'true');
    }

    document.querySelectorAll('[data-chart-point]').forEach(function (point) {
        point.addEventListener('mouseenter', function () { showTooltip(point); });
        point.addEventListener('focus', function () { showTooltip(point); });
        point.addEventListener('mouseleave', hideTooltip);
        point.addEventListener('blur', hideTooltip);
    });
});
</script>
@endsection

@extends('layouts.app')

@section('title', 'Dashboard Owner - Digicam Padang')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">

@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $maxChartTransaksi = max(1, (int) collect($monthlySeries)->max('total_transaksi'));
    $maxChartPendapatan = max(1, (int) collect($monthlySeries)->max('total_pendapatan'));
    $topFavorite = $kameraTerfavorit[0] ?? null;
@endphp

<section class="adm-page">
    <div class="container">

        {{-- Top Bar Owner --}}
        <div class="adm-topbar">
            <div class="adm-topbar-brand">
                <span class="adm-eyebrow">🌸 Panel Owner · Digicam Padang</span>
                <h1 class="adm-title">📊 Dashboard Laporan Owner</h1>
                <p class="adm-subtitle">
                    Periode aktif: <strong>{{ $periodeLabel }}</strong> · Pantau grafik penyewaan bulanan, kamera terfavorit, rekap per penyewa, serta ekspor laporan.
                </p>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                <a href="{{ route('owner.laporan.export-excel', ['periode' => 'bulanan', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                   class="adm-nav-pill active"
                   style="background: linear-gradient(135deg, #2D8A5F, #1F6F4A); border-color: #1F6F4A; color: #fff;">
                    📥 Ekspor Excel (.csv)
                </a>
                <a href="{{ route('owner.laporan.export-pdf', ['periode' => 'bulanan', 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                   class="adm-nav-pill">
                    📄 Ekspor PDF
                </a>
                <form method="POST" action="{{ route('owner.logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="adm-nav-pill adm-nav-pill-logout">
                        🚪 Keluar
                    </button>
                </form>
            </div>
        </div>

        {{-- Filter Bulan & Tahun --}}
        <form method="GET" action="{{ route('owner.dashboard') }}"
              style="background: var(--adm-card, #fff); border: 1px solid var(--adm-border, rgba(255,127,162,0.25)); border-radius: 16px; padding: 16px 20px; margin-bottom: 22px; display: flex; gap: 12px; flex-wrap: wrap; align-items: end;">
            <div>
                <label for="bulan" style="display: block; font-size: 0.78rem; font-weight: 600; color: var(--adm-muted); margin-bottom: 4px;">Bulan</label>
                <select id="bulan" name="bulan" style="padding: 9px 14px; border-radius: 10px; border: 1px solid rgba(255,127,162,0.35); background: #fff;">
                    @foreach($namaBulan as $num => $label)
                        <option value="{{ $num }}" @selected((int) $bulan === $num)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tahun" style="display: block; font-size: 0.78rem; font-weight: 600; color: var(--adm-muted); margin-bottom: 4px;">Tahun</label>
                <select id="tahun" name="tahun" style="padding: 9px 14px; border-radius: 10px; border: 1px solid rgba(255,127,162,0.35); background: #fff;">
                    @for($y = now('Asia/Jakarta')->year + 1; $y >= 2024; $y--)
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
                    <div class="adm-stat-label">Transaksi Valid ({{ $periodeLabel }})</div>
                    <div class="adm-stat-value">{{ $rekapBulanan['total_transaksi'] ?? 0 }}</div>
                    <div style="font-size: .76rem; color: var(--adm-muted); margin-top: 4px;">
                        Total durasi: {{ $rekapBulanan['total_durasi_jam'] ?? 0 }} jam
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">🧾</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Pendapatan ({{ $periodeLabel }})</div>
                    <div class="adm-stat-value" style="color: #15803D; font-size: 1.3rem;">
                        Rp {{ number_format($rekapBulanan['total_pendapatan'] ?? 0, 0, ',', '.') }}
                    </div>
                    <div style="font-size: .76rem; color: var(--adm-muted); margin-top: 4px;">
                        Rata-rata: Rp {{ number_format($rekapBulanan['rata_rata_nilai'] ?? 0, 0, ',', '.') }} / sewa
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">💰</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Kamera Terfavorit</div>
                    <div class="adm-stat-value" style="font-size: 1.08rem; color: #BE185D;">
                        {{ $topFavorite['nama_kamera'] ?? 'Belum Ada Data' }}
                    </div>
                    <div style="font-size: .76rem; color: var(--adm-muted); margin-top: 4px;">
                        @if($topFavorite)
                            {{ $topFavorite['jumlah_sewa'] }}x disewa · Rp {{ number_format($topFavorite['total_pendapatan'], 0, ',', '.') }}
                        @else
                            Belum ada penyewaan tercatat
                        @endif
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">🏆</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Status Armada Kamera</div>
                    <div class="adm-stat-value">{{ $totalKamera }} Unit</div>
                    <div style="font-size: .76rem; color: var(--adm-muted); margin-top: 4px;">
                        ✅ {{ $kameraTersedia }} Tersedia · 🔧 {{ $kameraPerbaikan }} Perbaikan · 📷 {{ $kameraTersewa }} Tersewa
                    </div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">📷</div>
            </div>
        </div>

        {{-- Grafik Penyewaan Bulanan (6 Bulan Terakhir) & Ringkasan Kamera Terfavorit (US-3001) --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-top: 22px;">
            {{-- Grafik Penyewaan Bulanan --}}
            <div style="background: #fff; border: 1px solid rgba(255,127,162,0.22); border-radius: 18px; padding: 22px; box-shadow: 0 6px 22px rgba(74,53,48,0.05);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                    <div>
                        <h3 style="margin: 0; font-size: 1.05rem; color: var(--color-text-heading);">📈 Grafik Penyewaan Bulanan</h3>
                        <p style="margin: 4px 0 0; font-size: 0.8rem; color: var(--adm-muted);">Tren 6 bulan terakhir hingga {{ $periodeLabel }}</p>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; align-items: end; height: 190px; padding-top: 14px; border-bottom: 1px solid rgba(255,127,162,0.22);">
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
                            <div style="font-size: 0.74rem; font-weight: 600; color: var(--color-text-heading);">{{ $bar['label'] }}</div>
                            <div style="font-size: 0.68rem; color: var(--adm-muted);">Rp {{ number_format($bar['total_pendapatan'] / 1000, 0, ',', '.') }}rb</div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Ringkasan Kamera Terfavorit --}}
            <div style="background: #fff; border: 1px solid rgba(255,127,162,0.22); border-radius: 18px; padding: 22px; box-shadow: 0 6px 22px rgba(74,53,48,0.05);">
                <h3 style="margin: 0 0 4px; font-size: 1.05rem; color: var(--color-text-heading);">🏆 Ringkasan Kamera Terfavorit</h3>
                <p style="margin: 0 0 14px; font-size: 0.8rem; color: var(--adm-muted);">Peringkat unit dengan jumlah penyewaan terbanyak</p>

                @forelse($kameraTerfavorit as $idx => $fav)
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; border-radius: 12px; background: {{ $idx === 0 ? 'rgba(255,127,162,0.12)' : 'rgba(250,246,237,0.7)' }}; margin-bottom: 8px;">
                        <div>
                            <strong style="color: var(--color-text-heading); font-size: 0.9rem;">
                                #{{ $idx + 1 }} {{ $fav['nama_kamera'] }}
                            </strong>
                            <div style="font-size: 0.76rem; color: var(--adm-muted);">
                                {{ $fav['merek'] }} · {{ $fav['total_durasi_jam'] }} jam total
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
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px; margin-top: 22px;">
            {{-- Rekap per Penyewa --}}
            <div style="background: #fff; border: 1px solid rgba(255,127,162,0.22); border-radius: 18px; padding: 22px; overflow-x: auto;">
                <h3 style="margin: 0 0 4px; font-size: 1.05rem; color: var(--color-text-heading);">👤 Rekap per Penyewa (Perorangan)</h3>
                <p style="margin: 0 0 14px; font-size: 0.8rem; color: var(--adm-muted);">Periode {{ $periodeLabel }}</p>

                <table style="width: 100%; border-collapse: collapse; font-size: 0.84rem;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 1.5px solid rgba(255,127,162,0.25); color: var(--adm-muted);">
                            <th style="padding: 8px 6px;">Penyewa</th>
                            <th style="padding: 8px 6px;">Sewa</th>
                            <th style="padding: 8px 6px;">Durasi</th>
                            <th style="padding: 8px 6px; text-align: right;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($perPenyewa as $p)
                            <tr style="border-bottom: 1px solid rgba(0,0,0,0.05);">
                                <td style="padding: 9px 6px;">
                                    <strong style="color: var(--color-text-heading);">{{ $p['nama_penyewa'] }}</strong>
                                    <div style="font-size: 0.74rem; color: var(--adm-muted);">
                                        {{ implode(', ', $p['unit_disewa'] ?? []) ?: '-' }}
                                    </div>
                                </td>
                                <td style="padding: 9px 6px;">{{ $p['jumlah_sewa'] }}x</td>
                                <td style="padding: 9px 6px;">{{ $p['total_durasi_jam'] }} jam</td>
                                <td style="padding: 9px 6px; text-align: right; font-weight: 600; color: #15803D;">
                                    Rp {{ number_format($p['total_pendapatan'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 16px 6px; text-align: center; color: var(--adm-muted);">
                                    Belum ada transaksi penyewa pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Rincian per Unit Kamera --}}
            <div style="background: #fff; border: 1px solid rgba(255,127,162,0.22); border-radius: 18px; padding: 22px; overflow-x: auto;">
                <h3 style="margin: 0 0 4px; font-size: 1.05rem; color: var(--color-text-heading);">📷 Rincian per Unit Kamera</h3>
                <p style="margin: 0 0 14px; font-size: 0.8rem; color: var(--adm-muted);">Periode {{ $periodeLabel }}</p>

                <table style="width: 100%; border-collapse: collapse; font-size: 0.84rem;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 1.5px solid rgba(255,127,162,0.25); color: var(--adm-muted);">
                            <th style="padding: 8px 6px;">Unit Kamera</th>
                            <th style="padding: 8px 6px;">Sewa</th>
                            <th style="padding: 8px 6px;">Durasi</th>
                            <th style="padding: 8px 6px; text-align: right;">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($perKamera as $k)
                            <tr style="border-bottom: 1px solid rgba(0,0,0,0.05);">
                                <td style="padding: 9px 6px;">
                                    <strong style="color: var(--color-text-heading);">{{ $k['nama_kamera'] }}</strong>
                                    <div style="font-size: 0.74rem; color: var(--adm-muted);">{{ $k['merek'] ?? '-' }}</div>
                                </td>
                                <td style="padding: 9px 6px;">{{ $k['jumlah_sewa'] }}x</td>
                                <td style="padding: 9px 6px;">{{ $k['total_durasi_jam'] }} jam</td>
                                <td style="padding: 9px 6px; text-align: right; font-weight: 600; color: #15803D;">
                                    Rp {{ number_format($k['total_pendapatan'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 16px 6px; text-align: center; color: var(--adm-muted);">
                                    Belum ada penyewaan unit kamera pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>
@endsection

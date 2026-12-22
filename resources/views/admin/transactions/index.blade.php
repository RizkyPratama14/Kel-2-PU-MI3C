@extends('layouts.app')

@section('title', 'Daftar Transaksi & Booking Masuk - Admin Digicam Padang')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">

@php
    $tz = 'Asia/Jakarta';
    $items = $transactions ?? $bookings ?? collect();
    $collection = $items instanceof \Illuminate\Pagination\AbstractPaginator
        ? $items->getCollection()
        : collect($items);

    $cameraFallbackMap = [
        1 => 'Canon EOS M10',
        2 => 'Sony Cyber-shot W320',
        3 => 'Kodak Pixpro FZ55',
    ];

    $totalCount = $items instanceof \Illuminate\Pagination\AbstractPaginator
        ? $items->total()
        : $collection->count();

    $pendingVerifikasiCount = $collection->filter(fn ($row) => ($row->status_booking ?? '') === 'Menunggu Verifikasi')->count();
    $aktifBerjalanCount = $collection->filter(fn ($row) => in_array($row->status_booking ?? '', ['Aktif', 'Menunggu Pembayaran'], true))->count();
    $lunasCount = $collection->filter(fn ($row) => ($row->status_pembayaran ?? '') === 'Lunas')->count();

    $formatMetode = static function (?string $metode): string {
        return match (strtolower((string) $metode)) {
            'bank_transfer' => 'Transfer Bank',
            'dana'          => 'DANA',
            'ovo'           => 'OVO',
            'gopay'         => 'GoPay',
            ''              => '-',
            default         => ucwords(str_replace('_', ' ', (string) $metode)),
        };
    };

    $formatWaHref = static function (?string $phone): ?string {
        if (!$phone) return null;
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '') return null;
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }
        return 'https://wa.me/' . $digits;
    };

    $bookingBadgeClass = static function (?string $status): string {
        return match ($status) {
            'Menunggu Verifikasi' => 'adm-bk-menunggu-verifikasi',
            'Menunggu Pembayaran' => 'adm-bk-menunggu-pembayaran',
            'Disetujui', 'Aktif'  => 'adm-bk-aktif',
            'Selesai'             => 'adm-bk-selesai',
            'Ditolak', 'Gagal'    => 'adm-bk-gagal',
            'Dibatalkan'          => 'adm-bk-dibatalkan',
            default               => 'adm-bk-dibatalkan',
        };
    };

    $paymentBadgeClass = static function (?string $status): string {
        return match ($status) {
            'Lunas'        => 'adm-pay-lunas',
            'Belum Bayar'  => 'adm-pay-belum',
            'Gagal'        => 'adm-pay-gagal',
            'Dikembalikan' => 'adm-pay-refund',
            default        => 'adm-pay-belum',
        };
    };
@endphp

<section class="adm-page">
    <div class="container">

        {{-- Admin Top Navigation Bar (Pink & Cream) --}}
        <div class="adm-topbar">
            <div class="adm-topbar-brand">
                <span class="adm-eyebrow">🌸 Panel Admin · Digicam Padang</span>
                <h1 class="adm-title">Daftar Transaksi & Booking Masuk</h1>
                <p class="adm-subtitle">
                    Pantau jadwal sewa, detail pembayaran online, serta status verifikasi setiap booking penyewa.
                </p>
            </div>

            <nav class="adm-nav-pills" aria-label="Navigasi Admin">
                @if(\Illuminate\Support\Facades\Route::has('admin.dashboard'))
                    <a href="{{ route('admin.dashboard') }}" class="adm-nav-pill">
                        🖥️ Dashboard
                    </a>
                @endif

                @if(\Illuminate\Support\Facades\Route::has('admin.ulasan.index'))
                    <a href="{{ route('admin.ulasan.index') }}" class="adm-nav-pill">
                        💬 Kritik &amp; Saran
                    </a>
                @endif

                @if(\Illuminate\Support\Facades\Route::has('admin.cameras.index'))
                    <a href="{{ route('admin.cameras.index') }}" class="adm-nav-pill">
                        📷 Manajemen Unit
                    </a>
                @elseif(\Illuminate\Support\Facades\Route::has('admin.units.index'))
                    <a href="{{ route('admin.units.index') }}" class="adm-nav-pill">
                        📷 Manajemen Unit
                    </a>
                @endif

                <a href="{{ \Illuminate\Support\Facades\Route::has('admin.transactions.index') ? route('admin.transactions.index') : '#' }}"
                   class="adm-nav-pill active">
                    📋 Transaksi Masuk
                </a>

                @if(\Illuminate\Support\Facades\Route::has('admin.logout'))
                    <form method="POST" action="{{ route('admin.logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="adm-nav-pill adm-nav-pill-logout">
                            🚪 Keluar
                        </button>
                    </form>
                @endif
            </nav>
        </div>

        {{-- Notifikasi / Alert --}}
        @include('admin.cameras.partials.alert-notifications')

        {{-- Ringkasan Statistik Transaksi --}}
        <div class="adm-stats-grid">
            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Total Booking Masuk</div>
                    <div class="adm-stat-value">{{ $totalCount }}</div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">📦</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Menunggu Verifikasi</div>
                    <div class="adm-stat-value" style="color: #B45309;">{{ $pendingVerifikasiCount }}</div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">⏳</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Aktif / Menunggu Bayar</div>
                    <div class="adm-stat-value" style="color: #BE185D;">{{ $aktifBerjalanCount }}</div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">📷</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Pembayaran Lunas</div>
                    <div class="adm-stat-value" style="color: #15803D;">{{ $lunasCount }}</div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">💳</div>
            </div>
        </div>

        {{-- Filter & Pencarian Cepat --}}
        <div class="adm-filter-card">
            <div class="adm-filter-grid">
                <div class="adm-filter-group">
                    <label for="admTxSearch">Cari Kode Booking / Penyewa / No. Transaksi</label>
                    <input type="text"
                           id="admTxSearch"
                           class="adm-filter-input"
                           value="{{ request('search', '') }}"
                           placeholder="Contoh: BK-2026..., nama penyewa, no. WA, PAY-...">
                </div>

                <div class="adm-filter-group">
                    <label for="admFilterBooking">Status Booking</label>
                    <select id="admFilterBooking" class="adm-filter-select">
                        <option value="">Semua Status Booking</option>
                        <option value="Menunggu Verifikasi" @selected(request('status_booking') === 'Menunggu Verifikasi')>Menunggu Verifikasi</option>
                        <option value="Disetujui" @selected(request('status_booking') === 'Disetujui')>Disetujui</option>
                        <option value="Ditolak" @selected(request('status_booking') === 'Ditolak')>Ditolak</option>
                        <option value="Selesai" @selected(request('status_booking') === 'Selesai')>Selesai</option>
                        <option value="Menunggu Pembayaran" @selected(request('status_booking') === 'Menunggu Pembayaran')>Menunggu Pembayaran</option>
                        <option value="Aktif" @selected(request('status_booking') === 'Aktif')>Aktif</option>
                        <option value="Dibatalkan" @selected(request('status_booking') === 'Dibatalkan')>Dibatalkan</option>
                        <option value="Gagal" @selected(request('status_booking') === 'Gagal')>Gagal</option>
                    </select>
                </div>

                <div class="adm-filter-group">
                    <label for="admFilterPayment">Status Pembayaran</label>
                    <select id="admFilterPayment" class="adm-filter-select">
                        <option value="">Semua Status Bayar</option>
                        <option value="Belum Bayar" @selected(request('status_pembayaran') === 'Belum Bayar')>Belum Bayar</option>
                        <option value="Lunas" @selected(request('status_pembayaran') === 'Lunas')>Lunas</option>
                        <option value="Gagal" @selected(request('status_pembayaran') === 'Gagal')>Gagal</option>
                        <option value="Dikembalikan" @selected(request('status_pembayaran') === 'Dikembalikan')>Dikembalikan</option>
                    </select>
                </div>

                <div>
                    <button type="button" id="admResetFilterBtn" class="adm-nav-pill" style="height: 41px;">
                        ↺ Reset
                    </button>
                </div>
            </div>
        </div>

        {{-- Tabel Daftar Booking / Transaksi Masuk --}}
        <div class="adm-table-card">
            <div class="adm-table-header">
                <h3>📋 Tabel Transaksi & Booking Masuk</h3>
                <span class="adm-count-pill">
                    Menampilkan <strong id="admVisibleCount">{{ $collection->count() }}</strong> transaksi
                </span>
            </div>

            @if($collection->isEmpty())
                <div class="adm-empty-state">
                    <div class="adm-empty-state-icon">🎀</div>
                    <h4>Belum Ada Transaksi / Booking Masuk</h4>
                    <p>Data pemesanan kamera dari penyewa akan tampil lengkap di halaman ini.</p>
                </div>
            @else
                {{-- Desktop / Tablet Table View --}}
                <div class="adm-table-scroll">
                    <table class="adm-table" id="admTransactionsTable">
                        <thead>
                            <tr>
                                <th>Kode Booking & Penyewa</th>
                                <th>Unit Kamera, Jadwal & Pickup</th>
                                <th>Detail Pembayaran Online</th>
                                <th>Status Booking & Perubahan</th>
                                <th style="text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($collection as $tx)
                                @php
                                    $penyewaNama = $tx->user->name ?? $tx->nama_penyewa ?? 'Penyewa';
                                    $penyewaWa = $tx->user->no_whatsapp ?? $tx->no_whatsapp ?? null;
                                    $penyewaEmail = $tx->user->email ?? $tx->email_penyewa ?? null;
                                    $waHref = $formatWaHref($penyewaWa);

                                    $unitNama = $tx->unit->nama
                                        ?? $tx->camera->nama
                                        ?? ($cameraFallbackMap[(int) ($tx->unit_id ?? 0)] ?? ('Unit #' . ($tx->unit_id ?? '-')));

                                    $mulaiAt = !empty($tx->mulai_at)
                                        ? \Carbon\Carbon::parse($tx->mulai_at)->setTimezone($tz)
                                        : null;
                                    $selesaiAt = !empty($tx->selesai_at)
                                        ? \Carbon\Carbon::parse($tx->selesai_at)->setTimezone($tz)
                                        : null;

                                    $paymentRef = $tx->payment_ref ?? $tx->nomor_transaksi ?? null;
                                    $metodeLabel = $formatMetode($tx->metode_pembayaran ?? null);
                                    $nominalPembayaran = (int) ($tx->nominal_pembayaran ?? $tx->estimasi_harga ?? 0);
                                    $statusPembayaran = $tx->status_pembayaran ?? 'Belum Bayar';
                                    $statusBooking = $tx->status_booking ?? 'Menunggu Verifikasi';

                                    $statusUpdatedAt = !empty($tx->status_updated_at)
                                        ? \Carbon\Carbon::parse($tx->status_updated_at)->setTimezone($tz)
                                        : null;

                                    $verifyUrl = \Illuminate\Support\Facades\Route::has('admin.transactions.verify')
                                        ? route('admin.transactions.verify', $tx)
                                        : (\Illuminate\Support\Facades\Route::has('admin.bookings.verify')
                                            ? route('admin.bookings.verify', $tx)
                                            : url('/admin/transactions/' . ($tx->id ?? 0) . '/verify'));

                                    $searchBlob = strtolower(implode(' ', array_filter([
                                        $tx->kode_booking ?? '',
                                        $penyewaNama,
                                        $penyewaWa ?? '',
                                        $penyewaEmail ?? '',
                                        $unitNama,
                                        $tx->lokasi_pickup ?? '',
                                        $paymentRef ?? '',
                                    ])));
                                @endphp
                                <tr class="js-tx-row"
                                    data-search="{{ $searchBlob }}"
                                    data-status-booking="{{ $statusBooking }}"
                                    data-status-pembayaran="{{ $statusPembayaran }}">
                                    {{-- 1. Kode Booking & Nama/Kontak Penyewa --}}
                                    <td>
                                        <div class="adm-cell-stack">
                                            <div class="adm-kode-badge">
                                                <span>{{ $tx->kode_booking ?? '-' }}</span>
                                                @if(!empty($tx->kode_booking))
                                                    <button type="button"
                                                            class="adm-copy-btn"
                                                            title="Salin kode booking"
                                                            data-kode="{{ $tx->kode_booking }}"
                                                            onclick="admCopyBookingCode(this.dataset.kode, this)">
                                                        📋
                                                    </button>
                                                @endif
                                            </div>

                                            <div class="adm-primary-text">{{ $penyewaNama }}</div>

                                            @if($penyewaWa)
                                                @if($waHref)
                                                    <a href="{{ $waHref }}" target="_blank" rel="noopener" class="adm-wa-link">
                                                        💬 {{ $penyewaWa }}
                                                    </a>
                                                @else
                                                    <span class="adm-secondary-text">📱 {{ $penyewaWa }}</span>
                                                @endif
                                            @endif

                                            @if($penyewaEmail)
                                                <span class="adm-secondary-text">✉️ {{ $penyewaEmail }}</span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- 2. Nama Unit Kamera, Tanggal & Jam Mulai–Selesai, Durasi, Lokasi Pickup --}}
                                    <td>
                                        <div class="adm-cell-stack">
                                            <div class="adm-primary-text">📷 {{ $unitNama }}</div>

                                            <div class="adm-secondary-text">
                                                <strong>Mulai:</strong>
                                                {{ $mulaiAt ? $mulaiAt->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                            </div>
                                            <div class="adm-secondary-text">
                                                <strong>Selesai:</strong>
                                                {{ $selesaiAt ? $selesaiAt->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                            </div>

                                            <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 2px;">
                                                <span class="adm-meta-chip">⏱️ {{ $tx->durasi_jam ?? 0 }} Jam</span>
                                                <span class="adm-meta-chip">📍 {{ $tx->lokasi_pickup ?? '-' }}</span>
                                            </div>

                                            @if(!empty($tx->catatan))
                                                <span class="adm-secondary-text" style="font-style: italic;">
                                                    📝 "{{ \Illuminate\Support\Str::limit($tx->catatan, 60) }}"
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- 3. Detail Pembayaran Online --}}
                                    <td>
                                        <div class="adm-cell-stack">
                                            <div>
                                                <span class="adm-secondary-text">No. Transaksi:</span><br>
                                                @if($paymentRef)
                                                    <span class="adm-ref-code">{{ $paymentRef }}</span>
                                                @else
                                                    <span class="adm-secondary-text" style="font-style: italic;">Belum ada nomor transaksi</span>
                                                @endif
                                            </div>

                                            <div class="adm-secondary-text">
                                                Metode: <strong>{{ $metodeLabel }}</strong>
                                            </div>

                                            <div class="adm-amount">
                                                Rp {{ number_format($nominalPembayaran, 0, ',', '.') }}
                                            </div>

                                            <span class="adm-pill {{ $paymentBadgeClass($statusPembayaran) }}">
                                                💳 {{ $statusPembayaran }}
                                            </span>
                                        </div>
                                    </td>

                                    {{-- 4. Status Booking & Waktu Perubahan Terakhir (status_updated_at) --}}
                                    <td>
                                        <div class="adm-cell-stack">
                                            <span class="adm-pill {{ $bookingBadgeClass($statusBooking) }}">
                                                {{ $statusBooking }}
                                            </span>

                                            <div class="adm-timestamp">
                                                <strong>Diubah (status_updated_at):</strong><br>
                                                @if($statusUpdatedAt)
                                                    <span>{{ $statusUpdatedAt->translatedFormat('d M Y, H:i') }} WIB</span>
                                                @else
                                                    <span style="font-style: italic;">Belum ada perubahan</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    {{-- 5. Tombol Aksi Memicu Modal/Form Verifikasi Rahmad Irwanda --}}
                                    <td style="text-align: center; vertical-align: middle;">
                                        <button type="button"
                                                class="adm-btn-verify {{ $statusBooking !== 'Menunggu Verifikasi' ? 'adm-btn-verify-outline' : '' }} js-open-verify-modal"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalVerifikasi"
                                                data-modal-target="modalVerifikasi"
                                                data-booking-id="{{ $tx->id ?? '' }}"
                                                data-kode-booking="{{ $tx->kode_booking ?? '' }}"
                                                data-penyewa="{{ $penyewaNama }}"
                                                data-no-whatsapp="{{ $penyewaWa ?? '' }}"
                                                data-email="{{ $penyewaEmail ?? '' }}"
                                                data-kamera="{{ $unitNama }}"
                                                data-mulai="{{ $mulaiAt ? $mulaiAt->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}"
                                                data-selesai="{{ $selesaiAt ? $selesaiAt->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}"
                                                data-durasi="{{ ($tx->durasi_jam ?? 0) . ' Jam' }}"
                                                data-lokasi="{{ $tx->lokasi_pickup ?? '-' }}"
                                                data-payment-ref="{{ $paymentRef ?? '-' }}"
                                                data-metode-pembayaran="{{ $metodeLabel }}"
                                                data-nominal="Rp {{ number_format($nominalPembayaran, 0, ',', '.') }}"
                                                data-status-pembayaran="{{ $statusPembayaran }}"
                                                data-status-booking="{{ $statusBooking }}"
                                                data-status-updated-at="{{ $statusUpdatedAt ? $statusUpdatedAt->translatedFormat('d M Y, H:i') . ' WIB' : 'Belum ada perubahan' }}"
                                                data-verify-url="{{ $verifyUrl }}"
                                                aria-label="Verifikasi booking {{ $tx->kode_booking ?? $tx->id }}">
                                            <span>{{ $statusBooking === 'Menunggu Verifikasi' ? '🛡️ Verifikasi' : '🔍 Kelola / Detail' }}</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Responsive Card View --}}
                <div class="adm-mobile-cards" id="admMobileTxCards">
                    @foreach($collection as $tx)
                        @php
                            $penyewaNama = $tx->user->name ?? $tx->nama_penyewa ?? 'Penyewa';
                            $penyewaWa = $tx->user->no_whatsapp ?? $tx->no_whatsapp ?? null;
                            $penyewaEmail = $tx->user->email ?? $tx->email_penyewa ?? null;
                            $waHref = $formatWaHref($penyewaWa);
                            $unitNama = $tx->unit->nama
                                ?? $tx->camera->nama
                                ?? ($cameraFallbackMap[(int) ($tx->unit_id ?? 0)] ?? ('Unit #' . ($tx->unit_id ?? '-')));
                            $mulaiAt = !empty($tx->mulai_at) ? \Carbon\Carbon::parse($tx->mulai_at)->setTimezone($tz) : null;
                            $selesaiAt = !empty($tx->selesai_at) ? \Carbon\Carbon::parse($tx->selesai_at)->setTimezone($tz) : null;
                            $paymentRef = $tx->payment_ref ?? $tx->nomor_transaksi ?? null;
                            $metodeLabel = $formatMetode($tx->metode_pembayaran ?? null);
                            $nominalPembayaran = (int) ($tx->nominal_pembayaran ?? $tx->estimasi_harga ?? 0);
                            $statusPembayaran = $tx->status_pembayaran ?? 'Belum Bayar';
                            $statusBooking = $tx->status_booking ?? 'Menunggu Verifikasi';
                            $statusUpdatedAt = !empty($tx->status_updated_at) ? \Carbon\Carbon::parse($tx->status_updated_at)->setTimezone($tz) : null;
                            $verifyUrl = \Illuminate\Support\Facades\Route::has('admin.transactions.verify')
                                ? route('admin.transactions.verify', $tx)
                                : (\Illuminate\Support\Facades\Route::has('admin.bookings.verify')
                                    ? route('admin.bookings.verify', $tx)
                                    : url('/admin/transactions/' . ($tx->id ?? 0) . '/verify'));
                            $searchBlob = strtolower(implode(' ', array_filter([
                                $tx->kode_booking ?? '',
                                $penyewaNama,
                                $penyewaWa ?? '',
                                $penyewaEmail ?? '',
                                $unitNama,
                                $tx->lokasi_pickup ?? '',
                                $paymentRef ?? '',
                            ])));
                        @endphp
                        <article class="adm-tx-card js-tx-row"
                                 data-search="{{ $searchBlob }}"
                                 data-status-booking="{{ $statusBooking }}"
                                 data-status-pembayaran="{{ $statusPembayaran }}">
                            <div class="adm-tx-card-top">
                                <span class="adm-kode-badge">{{ $tx->kode_booking ?? '-' }}</span>
                                <span class="adm-pill {{ $bookingBadgeClass($statusBooking) }}">{{ $statusBooking }}</span>
                            </div>

                            <div>
                                <div class="adm-primary-text">{{ $penyewaNama }}</div>
                                @if($penyewaWa)
                                    <div class="adm-secondary-text">💬 {{ $penyewaWa }}</div>
                                @endif
                                @if($penyewaEmail)
                                    <div class="adm-secondary-text">✉️ {{ $penyewaEmail }}</div>
                                @endif
                            </div>

                            <div class="adm-tx-card-section">
                                <span class="adm-tx-card-label">Unit & Jadwal Sewa</span>
                                <div class="adm-primary-text">📷 {{ $unitNama }}</div>
                                <div class="adm-secondary-text">Mulai: {{ $mulaiAt ? $mulaiAt->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}</div>
                                <div class="adm-secondary-text">Selesai: {{ $selesaiAt ? $selesaiAt->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}</div>
                                <div class="adm-secondary-text">⏱️ {{ $tx->durasi_jam ?? 0 }} Jam · 📍 {{ $tx->lokasi_pickup ?? '-' }}</div>
                            </div>

                            <div class="adm-tx-card-section">
                                <span class="adm-tx-card-label">Pembayaran Online</span>
                                <div class="adm-secondary-text">No. Transaksi: <strong>{{ $paymentRef ?? 'Belum ada' }}</strong></div>
                                <div class="adm-secondary-text">Metode: <strong>{{ $metodeLabel }}</strong></div>
                                <div class="adm-amount">Rp {{ number_format($nominalPembayaran, 0, ',', '.') }}</div>
                                <span class="adm-pill {{ $paymentBadgeClass($statusPembayaran) }}">💳 {{ $statusPembayaran }}</span>
                            </div>

                            <div class="adm-tx-card-section">
                                <div class="adm-timestamp">
                                    <strong>status_updated_at:</strong>
                                    {{ $statusUpdatedAt ? $statusUpdatedAt->translatedFormat('d M Y, H:i') . ' WIB' : 'Belum ada perubahan' }}
                                </div>
                                <button type="button"
                                        class="adm-btn-verify js-open-verify-modal"
                                        style="width: 100%; margin-top: 8px;"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalVerifikasi"
                                        data-modal-target="modalVerifikasi"
                                        data-booking-id="{{ $tx->id ?? '' }}"
                                        data-kode-booking="{{ $tx->kode_booking ?? '' }}"
                                        data-penyewa="{{ $penyewaNama }}"
                                        data-no-whatsapp="{{ $penyewaWa ?? '' }}"
                                        data-email="{{ $penyewaEmail ?? '' }}"
                                        data-kamera="{{ $unitNama }}"
                                        data-mulai="{{ $mulaiAt ? $mulaiAt->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}"
                                        data-selesai="{{ $selesaiAt ? $selesaiAt->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}"
                                        data-durasi="{{ ($tx->durasi_jam ?? 0) . ' Jam' }}"
                                        data-lokasi="{{ $tx->lokasi_pickup ?? '-' }}"
                                        data-payment-ref="{{ $paymentRef ?? '-' }}"
                                        data-metode-pembayaran="{{ $metodeLabel }}"
                                        data-nominal="Rp {{ number_format($nominalPembayaran, 0, ',', '.') }}"
                                        data-status-pembayaran="{{ $statusPembayaran }}"
                                        data-status-booking="{{ $statusBooking }}"
                                        data-status-updated-at="{{ $statusUpdatedAt ? $statusUpdatedAt->translatedFormat('d M Y, H:i') . ' WIB' : 'Belum ada perubahan' }}"
                                        data-verify-url="{{ $verifyUrl }}">
                                    {{ $statusBooking === 'Menunggu Verifikasi' ? '🛡️ Verifikasi Booking' : '🔍 Kelola / Detail' }}
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Empty State Ketika Filter Tidak Menemukan Hasil --}}
                <div class="adm-empty-state" id="admFilterEmptyState" style="display: none;">
                    <div class="adm-empty-state-icon">🔎</div>
                    <h4>Tidak Ada Transaksi yang Cocok</h4>
                    <p>Coba ubah kata kunci pencarian atau filter status di atas.</p>
                </div>

                @if($items instanceof \Illuminate\Pagination\AbstractPaginator && $items->hasPages())
                    <div class="adm-pagination-wrap">
                        {{ $items->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</section>

{{-- Integrasi Modal Verifikasi milik Rahmad Irwanda (jika partial sudah tersedia) --}}
@includeIf('admin.transactions.partials.verification-modal')
@includeIf('admin.transactions.partials.verify-modal')
@includeIf('admin.transactions.modal-verifikasi')
@stack('modals')

{{-- Fallback Bridge Modal (aktif hanya jika modal milik Rahmad Irwanda belum terpasang di DOM) --}}
<div class="adm-modal-backdrop"
     id="admVerificationBridgeModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="admVerifyBridgeTitle"
     aria-hidden="true">
    <div class="adm-modal" onclick="event.stopPropagation()">
        <div class="adm-modal-header">
            <h3 id="admVerifyBridgeTitle">🛡️ Detail & Pemicu Verifikasi Booking</h3>
            <button type="button" class="adm-modal-close js-close-verify-bridge" aria-label="Tutup dialog">&times;</button>
        </div>
        <div class="adm-modal-body">
            <div class="adm-modal-unit-box">
                <div class="adm-modal-unit-name" id="admVerifyKode">-</div>
                <div class="adm-modal-unit-meta" id="admVerifyPenyewa">-</div>
            </div>
            <div style="display: grid; gap: 6px; font-size: 0.85rem; margin-bottom: 14px;">
                <div><strong>Unit Kamera:</strong> <span id="admVerifyKamera">-</span></div>
                <div><strong>Jadwal Sewa:</strong> <span id="admVerifyJadwal">-</span></div>
                <div><strong>Lokasi Pickup:</strong> <span id="admVerifyLokasi">-</span></div>
                <div><strong>Pembayaran:</strong> <span id="admVerifyBayar">-</span></div>
                <div><strong>Status Saat Ini:</strong> <span id="admVerifyStatus">-</span></div>
            </div>
            <div class="adm-modal-active-warn is-visible" style="margin-top: 0;">
                ℹ️ Tombol ini siap terhubung dengan modal/form verifikasi milik <strong>Rahmad Irwanda</strong>
                (target elemen <code>#modalVerifikasi</code> atau listener event <code>open-verification-modal</code>).
            </div>
        </div>
        <div class="adm-modal-footer">
            <button type="button" class="adm-btn-cancel js-close-verify-bridge">Tutup</button>
        </div>
    </div>
</div>

<script>
    function admCopyBookingCode(kode, btn) {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(kode).then(() => {
            const orig = btn.textContent;
            btn.textContent = '✅';
            setTimeout(() => { btn.textContent = orig; }, 1500);
        });
    }

    (function () {
        // 1. Filter Tabel & Kartu Mobile secara Real-Time
        const searchInput = document.getElementById('admTxSearch');
        const bookingSelect = document.getElementById('admFilterBooking');
        const paymentSelect = document.getElementById('admFilterPayment');
        const resetBtn = document.getElementById('admResetFilterBtn');
        const visibleCountEl = document.getElementById('admVisibleCount');
        const emptyFilterEl = document.getElementById('admFilterEmptyState');

        function applyTxFilters() {
            const q = (searchInput?.value || '').trim().toLowerCase();
            const bk = bookingSelect?.value || '';
            const pay = paymentSelect?.value || '';

            const tableRows = document.querySelectorAll('#admTransactionsTable tbody .js-tx-row');
            const mobileCards = document.querySelectorAll('#admMobileTxCards .js-tx-row');
            let visibleDesktop = 0;

            const checkMatch = (el) => {
                const text = el.dataset.search || '';
                const rowBk = el.dataset.statusBooking || '';
                const rowPay = el.dataset.statusPembayaran || '';
                return (!q || text.includes(q))
                    && (!bk || rowBk === bk)
                    && (!pay || rowPay === pay);
            };

            tableRows.forEach(row => {
                const match = checkMatch(row);
                row.style.display = match ? '' : 'none';
                if (match) visibleDesktop++;
            });

            mobileCards.forEach(card => {
                card.style.display = checkMatch(card) ? '' : 'none';
            });

            if (visibleCountEl) {
                visibleCountEl.textContent = String(visibleDesktop);
            }
            if (emptyFilterEl && tableRows.length > 0) {
                emptyFilterEl.style.display = visibleDesktop === 0 ? 'block' : 'none';
            }
        }

        searchInput?.addEventListener('input', applyTxFilters);
        bookingSelect?.addEventListener('change', applyTxFilters);
        paymentSelect?.addEventListener('change', applyTxFilters);
        resetBtn?.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            if (bookingSelect) bookingSelect.value = '';
            if (paymentSelect) paymentSelect.value = '';
            applyTxFilters();
        });

        // 2. Pemicu Modal/Form Verifikasi Rahmad Irwanda
        const bridgeModal = document.getElementById('admVerificationBridgeModal');

        function closeBridgeModal() {
            if (!bridgeModal) return;
            bridgeModal.classList.remove('is-open');
            bridgeModal.setAttribute('aria-hidden', 'true');
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-open-verify-modal');
            if (btn) {
                const payload = {
                    bookingId: btn.dataset.bookingId || '',
                    kodeBooking: btn.dataset.kodeBooking || '',
                    penyewa: btn.dataset.penyewa || '',
                    noWhatsapp: btn.dataset.noWhatsapp || '',
                    email: btn.dataset.email || '',
                    kamera: btn.dataset.kamera || '',
                    mulai: btn.dataset.mulai || '',
                    selesai: btn.dataset.selesai || '',
                    durasi: btn.dataset.durasi || '',
                    lokasi: btn.dataset.lokasi || '',
                    paymentRef: btn.dataset.paymentRef || '',
                    metodePembayaran: btn.dataset.metodePembayaran || '',
                    nominal: btn.dataset.nominal || '',
                    statusPembayaran: btn.dataset.statusPembayaran || '',
                    statusBooking: btn.dataset.statusBooking || '',
                    statusUpdatedAt: btn.dataset.statusUpdatedAt || '',
                    verifyUrl: btn.dataset.verifyUrl || '',
                    triggerButton: btn,
                };

                // Kirim event & callback standar agar modal Rahmad Irwanda langsung terisi
                window.dispatchEvent(new CustomEvent('open-verification-modal', { detail: payload }));
                if (typeof window.openVerificationModal === 'function') {
                    window.openVerificationModal(payload);
                    return;
                }

                // Cek apakah modal Rahmad Irwanda sudah tersedia di DOM
                const rahmadModal = document.getElementById('modalVerifikasi')
                    || document.getElementById('modal-verifikasi')
                    || document.getElementById('verifyModal');

                if (rahmadModal) {
                    // Jika Bootstrap tidak terpasang, bantu buka modal secara manual
                    if (typeof window.bootstrap === 'undefined') {
                        rahmadModal.classList.add('show', 'is-open');
                        rahmadModal.style.display = 'flex';
                        rahmadModal.setAttribute('aria-hidden', 'false');
                    }
                    return;
                }

                // Fallback bridge modal jika modal Rahmad belum digabung ke branch ini
                if (bridgeModal) {
                    document.getElementById('admVerifyKode').textContent = payload.kodeBooking || ('Booking #' + payload.bookingId);
                    document.getElementById('admVerifyPenyewa').textContent = payload.penyewa + (payload.noWhatsapp ? ' · ' + payload.noWhatsapp : '');
                    document.getElementById('admVerifyKamera').textContent = payload.kamera;
                    document.getElementById('admVerifyJadwal').textContent = payload.mulai + ' s/d ' + payload.selesai + ' (' + payload.durasi + ')';
                    document.getElementById('admVerifyLokasi').textContent = payload.lokasi;
                    document.getElementById('admVerifyBayar').textContent = payload.metodePembayaran + ' · ' + payload.nominal + ' (' + payload.statusPembayaran + ', Ref: ' + payload.paymentRef + ')';
                    document.getElementById('admVerifyStatus').textContent = payload.statusBooking + ' (Diubah: ' + payload.statusUpdatedAt + ')';
                    bridgeModal.classList.add('is-open');
                    bridgeModal.setAttribute('aria-hidden', 'false');
                }
                return;
            }

            if (e.target.closest('.js-close-verify-bridge') || e.target === bridgeModal) {
                closeBridgeModal();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeBridgeModal();
            }
        });
    })();
</script>
@endsection

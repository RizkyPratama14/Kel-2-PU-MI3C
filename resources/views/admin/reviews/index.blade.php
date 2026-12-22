@extends('layouts.app')

@section('title', 'Daftar Kritik & Saran - Admin Digicam Padang')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">

@php
    $tz = 'Asia/Jakarta';
    $kategoriOptions = [
        'kritik_saran' => 'Kritik & Saran',
        'kritik'       => 'Kritik Saja',
        'saran'        => 'Saran Saja',
        'semua'        => 'Semua Masukan (termasuk Ulasan)',
    ];
    $kategoriLabels = [
        'kritik' => 'Kritik',
        'saran'  => 'Saran',
        'ulasan' => 'Ulasan',
    ];
    $isFiltered = ($search ?? '') !== '' || ($kategori ?? 'kritik_saran') !== 'kritik_saran' || ($urutan ?? 'terbaru') !== 'terbaru';
@endphp

<section class="adm-page">
    <div class="container">

        {{-- Top Bar Admin --}}
        <div class="adm-topbar">
            <div class="adm-topbar-brand">
                <span class="adm-eyebrow">🌸 Panel Admin · Evaluasi Layanan (US-1007)</span>
                <h1 class="adm-title">💬 Daftar Kritik &amp; Saran Penyewa</h1>
                <p class="adm-subtitle">
                    Baca masukan, kritik, dan saran dari penyewa untuk meningkatkan kualitas unit kamera dan pelayanan Digicam Padang.
                </p>
            </div>

            <nav class="adm-nav-pills" aria-label="Navigasi Admin">
                <a href="{{ route('admin.dashboard') }}" class="adm-nav-pill">
                    🖥️ Dashboard
                </a>
                <a href="{{ route('admin.cameras.index') }}" class="adm-nav-pill">
                    📷 Kelola Unit Kamera
                </a>
                <a href="{{ route('admin.transactions.index') }}" class="adm-nav-pill">
                    📋 Transaksi Masuk
                </a>
                <a href="{{ route('admin.ulasan.index') }}" class="adm-nav-pill active">
                    💬 Kritik &amp; Saran
                </a>
                <form method="POST" action="{{ route('admin.logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="adm-nav-pill adm-nav-pill-logout">
                        🚪 Keluar
                    </button>
                </form>
            </nav>
        </div>

        {{-- KPI Cards Ringkasan Masukan --}}
        <div class="adm-stats-grid">
            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Total Kritik &amp; Saran</div>
                    <div class="adm-stat-value">{{ $ringkasan['kritik_saran'] ?? 0 }}</div>
                    <div class="adm-secondary-text" style="margin-top: 4px;">Masukan evaluasi layanan</div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">💬</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Kritik Masuk</div>
                    <div class="adm-stat-value" style="color: #BE123C;">{{ $ringkasan['kritik'] ?? 0 }}</div>
                    <div class="adm-secondary-text" style="margin-top: 4px;">Perlu tindak lanjut perbaikan</div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">📝</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Saran Masuk</div>
                    <div class="adm-stat-value" style="color: #B45309;">{{ $ringkasan['saran'] ?? 0 }}</div>
                    <div class="adm-secondary-text" style="margin-top: 4px;">Ide pengembangan layanan</div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">💡</div>
            </div>

            <div class="adm-stat-card">
                <div>
                    <div class="adm-stat-label">Total Semua Masukan</div>
                    <div class="adm-stat-value" style="color: #15803D;">{{ $ringkasan['semua'] ?? 0 }}</div>
                    <div class="adm-secondary-text" style="margin-top: 4px;">Termasuk {{ $ringkasan['ulasan'] ?? 0 }} ulasan kamera</div>
                </div>
                <div class="adm-stat-icon" aria-hidden="true">⭐</div>
            </div>
        </div>

        {{-- Filter Pencarian & Urutan Tanggal --}}
        <div class="own-filter-card">
            <form method="GET" action="{{ route('admin.ulasan.index') }}" class="own-filter-form" id="reviewFilterForm">
                <div class="own-filter-field is-grow">
                    <label for="searchReview">Cari Kritik &amp; Saran</label>
                    <input type="text"
                           id="searchReview"
                           name="q"
                           class="adm-filter-input"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari nama pengirim, judul, atau isi kritik &amp; saran...">
                </div>

                <div class="own-filter-field" style="min-width: 190px;">
                    <label for="kategoriReview">Kategori</label>
                    <select id="kategoriReview" name="kategori" class="adm-filter-select">
                        @foreach($kategoriOptions as $key => $label)
                            <option value="{{ $key }}" @selected(($kategori ?? 'kritik_saran') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="own-filter-field" style="min-width: 170px;">
                    <label for="urutanReview">Urutkan Tanggal</label>
                    <select id="urutanReview" name="urutan" class="adm-filter-select">
                        <option value="terbaru" @selected(($urutan ?? 'terbaru') === 'terbaru')>Terbaru lebih dulu</option>
                        <option value="terlama" @selected(($urutan ?? 'terbaru') === 'terlama')>Terlama lebih dulu</option>
                    </select>
                </div>

                <button type="submit" class="own-btn-primary">🔍 Terapkan</button>

                @if($isFiltered)
                    <a href="{{ route('admin.ulasan.index') }}" class="own-btn-secondary">↺ Reset</a>
                @endif
            </form>
        </div>

        {{-- Daftar Kritik & Saran --}}
        <div class="adm-table-card">
            <div class="adm-table-header">
                <h3>📬 Daftar Kritik &amp; Saran Masuk</h3>
                <span class="adm-count-pill" id="reviewVisibleCount">
                    {{ $reviews->count() }} masukan ditampilkan
                </span>
            </div>

            @if($reviews->isEmpty())
                <div class="adm-empty-state">
                    <div class="adm-empty-state-icon">📭</div>
                    <h4>{{ $isFiltered ? 'Tidak Ada Kritik & Saran yang Cocok' : 'Belum Ada Kritik & Saran Masuk' }}</h4>
                    <p>
                        @if($isFiltered)
                            Coba ubah kata kunci pencarian atau filter kategori untuk melihat masukan lainnya.
                        @else
                            Kritik dan saran dari penyewa akan tampil di halaman ini secara otomatis begitu dikirim.
                        @endif
                    </p>
                    @if($isFiltered)
                        <a href="{{ route('admin.ulasan.index') }}" class="own-btn-secondary" style="margin-top: 14px;">
                            ↺ Tampilkan Semua Kritik &amp; Saran
                        </a>
                    @endif
                </div>
            @else
                {{-- Tampilan Tabel Desktop --}}
                <div class="adm-table-scroll">
                    <table class="adm-table" style="min-width: 820px;">
                        <thead>
                            <tr>
                                <th style="width: 22%;">Pengirim</th>
                                <th style="width: 12%;">Kategori</th>
                                <th style="width: 18%;">Tanggal Masuk</th>
                                <th>Isi Kritik &amp; Saran</th>
                                <th style="width: 13%; text-align: center;">Detail</th>
                            </tr>
                        </thead>
                        <tbody id="reviewTableBody">
                            @foreach($reviews as $rev)
                                @php
                                    $senderName = trim((string) optional($rev->user)->name) ?: 'Anonim';
                                    $initial = strtoupper(mb_substr($senderName, 0, 1));
                                    $kat = strtolower((string) ($rev->kategori ?? 'saran'));
                                    $katLabel = $kategoriLabels[$kat] ?? ucfirst($kat);
                                    $badgeClass = match ($kat) {
                                        'kritik' => 'own-review-badge-kritik',
                                        'ulasan' => 'own-review-badge-ulasan',
                                        default  => 'own-review-badge-saran',
                                    };
                                    $createdAtWib = $rev->created_at
                                        ? $rev->created_at->copy()->setTimezone($tz)
                                        : null;
                                    $dateFormatted = $createdAtWib ? $createdAtWib->translatedFormat('d M Y, H:i') . ' WIB' : '-';
                                    $relativeTime = $createdAtWib ? $createdAtWib->diffForHumans() : '';
                                    $messageText = (string) ($rev->isi_pesan ?? '');
                                    $isLong = mb_strlen($messageText) > 150;
                                    $excerpt = $isLong ? mb_substr($messageText, 0, 150) . '…' : $messageText;
                                    $cameraName = optional($rev->camera)->nama;
                                    $bookingCode = optional($rev->booking)->kode_booking;
                                @endphp
                                <tr data-review-row
                                    data-search="{{ mb_strtolower($senderName . ' ' . ($rev->judul ?? '') . ' ' . $messageText . ' ' . ($cameraName ?? '')) }}">
                                    <td>
                                        <div class="own-review-sender">
                                            <span class="own-review-avatar" aria-hidden="true">{{ $initial }}</span>
                                            <div>
                                                <div class="adm-primary-text">{{ $senderName }}</div>
                                                @if($cameraName)
                                                    <div class="adm-secondary-text">📷 {{ $cameraName }}</div>
                                                @endif
                                                @if($bookingCode)
                                                    <div class="adm-secondary-text">Kode: {{ $bookingCode }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="own-review-badge {{ $badgeClass }}">{{ $katLabel }}</span>
                                        @if($kat === 'ulasan' && $rev->rating)
                                            <div class="adm-secondary-text" style="margin-top: 4px; font-weight: 700; color: #B45309;">
                                                ★ {{ $rev->rating }}/5
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="adm-primary-text" style="font-size: 0.83rem;">{{ $dateFormatted }}</div>
                                        @if($relativeTime !== '')
                                            <div class="adm-timestamp">{{ $relativeTime }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!empty($rev->judul))
                                            <div class="own-review-title">{{ $rev->judul }}</div>
                                        @endif
                                        <p class="own-review-excerpt">{{ $excerpt }}</p>
                                    </td>
                                    <td style="text-align: center;">
                                        <button type="button"
                                                class="own-btn-detail"
                                                data-open-review-modal
                                                data-sender="{{ $senderName }}"
                                                data-kategori="{{ $katLabel }}"
                                                data-badge-class="{{ $badgeClass }}"
                                                data-date="{{ $dateFormatted }}"
                                                data-title="{{ $rev->judul ?? 'Tanpa Judul' }}"
                                                data-message="{{ $messageText }}"
                                                data-camera="{{ $cameraName ?? '-' }}"
                                                data-booking="{{ $bookingCode ?? '-' }}"
                                                data-rating="{{ $rev->rating ? ($rev->rating . '/5') : '-' }}">
                                            {{ $isLong ? '📖 Baca Selengkapnya' : '👁️ Detail' }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Tampilan Kartu Mobile (< 768px) --}}
                <div class="adm-mobile-cards" id="reviewMobileList">
                    @foreach($reviews as $rev)
                        @php
                            $senderName = trim((string) optional($rev->user)->name) ?: 'Anonim';
                            $initial = strtoupper(mb_substr($senderName, 0, 1));
                            $kat = strtolower((string) ($rev->kategori ?? 'saran'));
                            $katLabel = $kategoriLabels[$kat] ?? ucfirst($kat);
                            $badgeClass = match ($kat) {
                                'kritik' => 'own-review-badge-kritik',
                                'ulasan' => 'own-review-badge-ulasan',
                                default  => 'own-review-badge-saran',
                            };
                            $createdAtWib = $rev->created_at
                                ? $rev->created_at->copy()->setTimezone($tz)
                                : null;
                            $dateFormatted = $createdAtWib ? $createdAtWib->translatedFormat('d M Y, H:i') . ' WIB' : '-';
                            $messageText = (string) ($rev->isi_pesan ?? '');
                            $isLong = mb_strlen($messageText) > 130;
                            $excerpt = $isLong ? mb_substr($messageText, 0, 130) . '…' : $messageText;
                            $cameraName = optional($rev->camera)->nama;
                            $bookingCode = optional($rev->booking)->kode_booking;
                        @endphp
                        <article class="adm-tx-card"
                                 data-review-row
                                 data-search="{{ mb_strtolower($senderName . ' ' . ($rev->judul ?? '') . ' ' . $messageText . ' ' . ($cameraName ?? '')) }}">
                            <div class="adm-tx-card-top">
                                <div class="own-review-sender">
                                    <span class="own-review-avatar" aria-hidden="true">{{ $initial }}</span>
                                    <div>
                                        <div class="adm-primary-text">{{ $senderName }}</div>
                                        <div class="adm-timestamp">{{ $dateFormatted }}</div>
                                    </div>
                                </div>
                                <span class="own-review-badge {{ $badgeClass }}">{{ $katLabel }}</span>
                            </div>

                            <div class="adm-tx-card-section">
                                @if(!empty($rev->judul))
                                    <div class="own-review-title">{{ $rev->judul }}</div>
                                @endif
                                <p class="own-review-excerpt">{{ $excerpt }}</p>
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <span class="adm-secondary-text">
                                    {{ $cameraName ? '📷 ' . $cameraName : 'Evaluasi Umum' }}
                                </span>
                                <button type="button"
                                        class="own-btn-detail"
                                        data-open-review-modal
                                        data-sender="{{ $senderName }}"
                                        data-kategori="{{ $katLabel }}"
                                        data-badge-class="{{ $badgeClass }}"
                                        data-date="{{ $dateFormatted }}"
                                        data-title="{{ $rev->judul ?? 'Tanpa Judul' }}"
                                        data-message="{{ $messageText }}"
                                        data-camera="{{ $cameraName ?? '-' }}"
                                        data-booking="{{ $bookingCode ?? '-' }}"
                                        data-rating="{{ $rev->rating ? ($rev->rating . '/5') : '-' }}">
                                    {{ $isLong ? '📖 Baca Selengkapnya' : '👁️ Detail' }}
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Empty State Pencarian Instan --}}
                <div class="adm-empty-state" id="reviewLiveEmptyState" hidden>
                    <div class="adm-empty-state-icon">🔍</div>
                    <h4>Tidak Ada Hasil yang Cocok</h4>
                    <p>Tidak ditemukan kritik atau saran yang sesuai dengan kata kunci pencarian Anda.</p>
                </div>
            @endif
        </div>

    </div>
</section>

{{-- Modal Detail Kritik & Saran --}}
<div class="adm-modal-backdrop" id="reviewDetailModal" role="dialog" aria-modal="true" aria-labelledby="reviewModalHeading">
    <div class="adm-modal own-modal-wide">
        <div class="adm-modal-header">
            <h3 id="reviewModalHeading">💬 Detail Kritik &amp; Saran</h3>
            <button type="button" class="adm-modal-close" id="closeReviewModalTop" aria-label="Tutup modal">&times;</button>
        </div>

        <div class="adm-modal-body">
            <div class="own-detail-meta-grid">
                <div class="own-detail-meta-item">
                    <div class="own-detail-meta-label">Nama Pengirim</div>
                    <div class="own-detail-meta-val" id="modalReviewSender">-</div>
                </div>
                <div class="own-detail-meta-item">
                    <div class="own-detail-meta-label">Tanggal Masuk</div>
                    <div class="own-detail-meta-val" id="modalReviewDate">-</div>
                </div>
                <div class="own-detail-meta-item">
                    <div class="own-detail-meta-label">Kategori &amp; Unit</div>
                    <div class="own-detail-meta-val" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span class="own-review-badge" id="modalReviewKategori">-</span>
                        <span class="adm-secondary-text" id="modalReviewCamera">-</span>
                    </div>
                </div>
                <div class="own-detail-meta-item">
                    <div class="own-detail-meta-label">Kode Booking / Rating</div>
                    <div class="own-detail-meta-val" id="modalReviewBooking">-</div>
                </div>
            </div>

            <div class="own-detail-message-box">
                <div class="own-detail-meta-label" style="margin-bottom: 6px;">Judul &amp; Isi Masukan</div>
                <div class="own-review-title" id="modalReviewTitle" style="font-size: 0.96rem;">-</div>
                <p class="own-detail-message-text" id="modalReviewMessage">-</p>
            </div>
        </div>

        <div class="adm-modal-footer">
            <button type="button" class="adm-btn-cancel" id="closeReviewModalBottom">Tutup</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('reviewDetailModal');
    const closeTop = document.getElementById('closeReviewModalTop');
    const closeBottom = document.getElementById('closeReviewModalBottom');

    const modalSender = document.getElementById('modalReviewSender');
    const modalDate = document.getElementById('modalReviewDate');
    const modalKategori = document.getElementById('modalReviewKategori');
    const modalCamera = document.getElementById('modalReviewCamera');
    const modalBooking = document.getElementById('modalReviewBooking');
    const modalTitle = document.getElementById('modalReviewTitle');
    const modalMessage = document.getElementById('modalReviewMessage');

    function openModal(trigger) {
        if (!modal) return;
        modalSender.textContent = trigger.getAttribute('data-sender') || 'Anonim';
        modalDate.textContent = trigger.getAttribute('data-date') || '-';

        const badgeClass = trigger.getAttribute('data-badge-class') || 'own-review-badge-saran';
        modalKategori.className = 'own-review-badge ' + badgeClass;
        modalKategori.textContent = trigger.getAttribute('data-kategori') || 'Saran';

        const camera = trigger.getAttribute('data-camera') || '-';
        modalCamera.textContent = camera !== '-' ? ('📷 ' + camera) : 'Evaluasi Umum';

        const booking = trigger.getAttribute('data-booking') || '-';
        const rating = trigger.getAttribute('data-rating') || '-';
        modalBooking.textContent = (booking !== '-' ? booking : 'Tanpa Booking') + (rating !== '-' ? (' · ★ ' + rating) : '');

        modalTitle.textContent = trigger.getAttribute('data-title') || 'Tanpa Judul';
        modalMessage.textContent = trigger.getAttribute('data-message') || '-';

        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-open-review-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () { openModal(btn); });
    });

    if (closeTop) closeTop.addEventListener('click', closeModal);
    if (closeBottom) closeBottom.addEventListener('click', closeModal);
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    const searchInput = document.getElementById('searchReview');
    const countPill = document.getElementById('reviewVisibleCount');
    const desktopRows = Array.from(document.querySelectorAll('#reviewTableBody [data-review-row]'));
    const mobileCards = Array.from(document.querySelectorAll('#reviewMobileList [data-review-row]'));

    if (searchInput && (desktopRows.length > 0 || mobileCards.length > 0)) {
        searchInput.addEventListener('input', function () {
            const keyword = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;

            desktopRows.forEach(function (row) {
                const haystack = row.getAttribute('data-search') || '';
                const matched = keyword === '' || haystack.includes(keyword);
                row.style.display = matched ? '' : 'none';
                if (matched) visibleCount++;
            });

            mobileCards.forEach(function (card) {
                const haystack = card.getAttribute('data-search') || '';
                const matched = keyword === '' || haystack.includes(keyword);
                card.style.display = matched ? '' : 'none';
            });

            if (countPill) {
                countPill.textContent = visibleCount + ' masukan ditampilkan';
            }

            const liveEmpty = document.getElementById('reviewLiveEmptyState');
            if (liveEmpty) {
                liveEmpty.hidden = visibleCount > 0;
            }
        });
    }
});
</script>
@endsection

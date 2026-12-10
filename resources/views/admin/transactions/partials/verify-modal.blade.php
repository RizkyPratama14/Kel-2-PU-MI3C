{{--
    Task 14 [US-2003] — Modal & Form Verifikasi Transaksi Admin
    Terintegrasi dengan admin/transactions/index.blade.php & route('admin.transactions.verify')
--}}
<div class="adm-modal-backdrop"
     id="modalVerifikasi"
     role="dialog"
     aria-modal="true"
     aria-labelledby="admVerifyModalTitle"
     aria-hidden="true">
    <div class="adm-modal" style="max-width: 560px;" onclick="event.stopPropagation()">
        <div class="adm-modal-header">
            <h3 id="admVerifyModalTitle">
                <span aria-hidden="true">🛡️</span>
                Verifikasi Transaksi Booking
            </h3>
            <button type="button"
                    class="adm-modal-close js-close-verify-modal"
                    aria-label="Tutup dialog">&times;</button>
        </div>

        <form id="admVerifyForm" method="POST" action="">
            @csrf
            @method('PATCH')

            <div class="adm-modal-body">
                {{-- Ringkasan Booking --}}
                <div class="adm-modal-unit-box" style="margin-bottom: 14px;">
                    <div class="adm-modal-unit-name" id="vModalKode">-</div>
                    <div class="adm-modal-unit-meta" id="vModalPenyewa">-</div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px 14px; font-size: 0.84rem; margin-bottom: 16px; background: #FFFDF9; border: 1px solid var(--adm-pink-border); border-radius: 12px; padding: 12px 14px;">
                    <div>
                        <span style="color: var(--adm-muted); display: block; font-size: 0.75rem;">Unit Kamera</span>
                        <strong id="vModalKamera">-</strong>
                    </div>
                    <div>
                        <span style="color: var(--adm-muted); display: block; font-size: 0.75rem;">Lokasi Pickup</span>
                        <strong id="vModalLokasi">-</strong>
                    </div>
                    <div>
                        <span style="color: var(--adm-muted); display: block; font-size: 0.75rem;">Jadwal Sewa</span>
                        <strong id="vModalJadwal">-</strong>
                    </div>
                    <div>
                        <span style="color: var(--adm-muted); display: block; font-size: 0.75rem;">Pembayaran</span>
                        <strong id="vModalBayar">-</strong>
                    </div>
                    <div style="grid-column: 1 / -1; padding-top: 8px; border-top: 1px dashed var(--adm-pink-border);">
                        <span style="color: var(--adm-muted); font-size: 0.78rem;">Status Saat Ini:</span>
                        <strong id="vModalStatus" style="color: var(--adm-pink-hover); margin-left: 4px;">-</strong>
                    </div>
                </div>

                {{-- Pilihan Keputusan Verifikasi --}}
                <div style="margin-bottom: 14px;">
                    <label for="vModalStatusSelect" style="display: block; font-size: 0.84rem; font-weight: 700; color: var(--adm-heading); margin-bottom: 6px;">
                        Keputusan Verifikasi <span style="color: #C93B4B;">*</span>
                    </label>
                    <select id="vModalStatusSelect"
                            name="status_verifikasi"
                            class="adm-filter-select"
                            style="width: 100%;"
                            required>
                        <option value="Disetujui">✅ Disetujui — Kunci Jadwal &amp; Masuk Rekap Bulanan</option>
                        <option value="Ditolak">❌ Ditolak — Bebaskan Jadwal Unit (Wajib Alasan)</option>
                        <option value="Selesai">🏁 Selesai — Penyewaan Telah Dikembalikan</option>
                    </select>
                </div>

                {{-- Alasan Penolakan (Wajib saat Ditolak) --}}
                <div id="vModalAlasanWrap" style="margin-bottom: 14px; display: none;">
                    <label for="vModalAlasan" style="display: block; font-size: 0.84rem; font-weight: 700; color: #C93B4B; margin-bottom: 6px;">
                        Alasan Penolakan <span>*</span>
                    </label>
                    <textarea id="vModalAlasan"
                              name="alasan_penolakan"
                              rows="3"
                              placeholder="Tuliskan alasan penolakan yang jelas untuk penyewa (misal: Bukti DP belum sesuai / KTP tidak terbaca)..."
                              style="width: 100%; border-radius: 10px; border: 1.5px solid rgba(201,59,75,0.4); padding: 10px 12px; font-family: inherit; font-size: 0.86rem; background: #FFF9FA;"></textarea>
                </div>

                {{-- Status Pembayaran (Opsional) --}}
                <div>
                    <label for="vModalPayStatus" style="display: block; font-size: 0.82rem; font-weight: 600; color: var(--adm-heading); margin-bottom: 6px;">
                        Pembaruan Status Pembayaran (Opsional)
                    </label>
                    <select id="vModalPayStatus" name="status_pembayaran" class="adm-filter-select" style="width: 100%;">
                        <option value="">-- Biarkan seperti saat ini --</option>
                        <option value="Belum Bayar">Belum Bayar</option>
                        <option value="Lunas">Lunas</option>
                        <option value="Gagal">Gagal</option>
                        <option value="Dikembalikan">Dikembalikan</option>
                    </select>
                </div>
            </div>

            <div class="adm-modal-footer">
                <button type="button" class="adm-btn-cancel js-close-verify-modal">Batal</button>
                <button type="submit" class="adm-btn-verify" id="vModalSubmitBtn">
                    💾 Simpan Verifikasi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('modalVerifikasi');
    if (!modal) return;

    const form = document.getElementById('admVerifyForm');
    const statusSelect = document.getElementById('vModalStatusSelect');
    const alasanWrap = document.getElementById('vModalAlasanWrap');
    const alasanInput = document.getElementById('vModalAlasan');
    const paySelect = document.getElementById('vModalPayStatus');
    const submitBtn = document.getElementById('vModalSubmitBtn');

    function syncAlasanVisibility() {
        const isRejected = statusSelect.value === 'Ditolak';
        alasanWrap.style.display = isRejected ? 'block' : 'none';
        alasanInput.required = isRejected;
        if (!isRejected) {
            alasanInput.value = '';
        }
    }

    function openVerifyModal(payload) {
        document.getElementById('vModalKode').textContent = payload.kodeBooking || ('Booking #' + payload.bookingId);
        document.getElementById('vModalPenyewa').textContent = payload.penyewa + (payload.noWhatsapp ? ' · ' + payload.noWhatsapp : '');
        document.getElementById('vModalKamera').textContent = payload.kamera || '-';
        document.getElementById('vModalLokasi').textContent = payload.lokasi || '-';
        document.getElementById('vModalJadwal').textContent = (payload.mulai || '-') + ' s/d ' + (payload.selesai || '-') + ' (' + (payload.durasi || '-') + ')';
        document.getElementById('vModalBayar').textContent = (payload.metodePembayaran || '-') + ' · ' + (payload.nominal || '-') + ' (' + (payload.statusPembayaran || '-') + ')';
        document.getElementById('vModalStatus').textContent = payload.statusBooking || '-';

        form.setAttribute('action', payload.verifyUrl || '#');

        if (['Disetujui', 'Ditolak', 'Selesai'].includes(payload.statusBooking)) {
            statusSelect.value = payload.statusBooking;
        } else {
            statusSelect.value = 'Disetujui';
        }
        paySelect.value = '';
        syncAlasanVisibility();

        submitBtn.disabled = false;
        submitBtn.textContent = '💾 Simpan Verifikasi';

        modal.classList.add('is-open');
        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeVerifyModal() {
        modal.classList.remove('is-open');
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
    }

    window.openVerificationModal = openVerifyModal;
    window.addEventListener('open-verification-modal', function (e) {
        if (e.detail) openVerifyModal(e.detail);
    });

    statusSelect.addEventListener('change', syncAlasanVisibility);

    document.addEventListener('click', function (e) {
        if (e.target.closest('.js-close-verify-modal') || e.target === modal) {
            closeVerifyModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) {
            closeVerifyModal();
        }
    });

    form.addEventListener('submit', function (e) {
        if (statusSelect.value === 'Ditolak' && !alasanInput.value.trim()) {
            e.preventDefault();
            alasanInput.focus();
            alert('Alasan penolakan wajib diisi ketika transaksi ditolak.');
            return;
        }
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';
    });
})();
</script>

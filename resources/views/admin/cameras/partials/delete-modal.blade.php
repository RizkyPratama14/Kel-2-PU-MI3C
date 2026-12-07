{{--
    Task 8 [US-2002] — Dialog Konfirmasi Hapus Unit Kamera
    Dikerjakan oleh: Tri Wulan Dari Septia Anantha (Front End)

    Cara pakai (cukup panggil 1x di halaman manajemen unit Ririn):
    @include('admin.cameras.partials.delete-modal')
--}}

@once
    <link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">
@endonce

<div class="adm-modal-backdrop"
     id="admDeleteCameraModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="admDeleteModalTitle"
     aria-hidden="true">
    <div class="adm-modal" onclick="event.stopPropagation()">
        <div class="adm-modal-header">
            <h3 id="admDeleteModalTitle">
                <span aria-hidden="true">🗑️</span>
                Konfirmasi Hapus Unit
            </h3>
            <button type="button"
                    class="adm-modal-close js-close-delete-modal"
                    aria-label="Tutup dialog">&times;</button>
        </div>

        <div class="adm-modal-body">
            <div class="adm-modal-unit-box">
                <div class="adm-modal-unit-name" id="admDeleteUnitName">Unit Kamera</div>
                <div class="adm-modal-unit-meta" id="admDeleteUnitMeta">Merek · Status</div>
            </div>

            <div class="adm-modal-warning">
                Apakah Anda yakin ingin menghapus unit kamera ini secara permanen?
                Tindakan ini tidak dapat dibatalkan setelah unit dihapus dari katalog.
            </div>

            <div class="adm-modal-active-warn" id="admDeleteActiveWarn">
                ⚠️ <strong>Perhatian:</strong> Unit ini terdeteksi masih memiliki
                <span id="admDeleteActiveCount">0</span> transaksi/booking aktif.
                Sistem akan menolak penghapusan untuk melindungi riwayat transaksi penyewa.
            </div>
        </div>

        <div class="adm-modal-footer">
            <button type="button" class="adm-btn-cancel js-close-delete-modal">Batal</button>
            <form id="admDeleteCameraForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <button type="submit" class="adm-btn-danger" id="admDeleteSubmitBtn">
                    Ya, Hapus Unit
                </button>
            </form>
        </div>
    </div>
</div>

@once
    <script>
        (function () {
            const modal = document.getElementById('admDeleteCameraModal');
            if (!modal) return;

            const form = document.getElementById('admDeleteCameraForm');
            const nameEl = document.getElementById('admDeleteUnitName');
            const metaEl = document.getElementById('admDeleteUnitMeta');
            const warnEl = document.getElementById('admDeleteActiveWarn');
            const countEl = document.getElementById('admDeleteActiveCount');
            const submitBtn = document.getElementById('admDeleteSubmitBtn');

            function openDeleteModal(trigger) {
                const unitName = trigger.dataset.cameraName || 'Unit Kamera';
                const unitMerek = trigger.dataset.cameraMerek || '-';
                const unitStatus = trigger.dataset.cameraStatus || 'Tersedia';
                const deleteUrl = trigger.dataset.deleteUrl || '#';
                const activeCount = parseInt(trigger.dataset.activeBookings || '0', 10);

                nameEl.textContent = unitName;
                metaEl.textContent = unitMerek + ' · Status saat ini: ' + unitStatus;
                form.setAttribute('action', deleteUrl);

                if (activeCount > 0) {
                    countEl.textContent = String(activeCount);
                    warnEl.classList.add('is-visible');
                } else {
                    warnEl.classList.remove('is-visible');
                }

                submitBtn.disabled = false;
                submitBtn.textContent = 'Ya, Hapus Unit';

                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
            }

            function closeDeleteModal() {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
            }

            document.addEventListener('click', function (e) {
                const trigger = e.target.closest('.js-open-delete-modal');
                if (trigger) {
                    e.preventDefault();
                    openDeleteModal(trigger);
                    return;
                }

                if (e.target.closest('.js-close-delete-modal') || e.target === modal) {
                    closeDeleteModal();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                    closeDeleteModal();
                }
            });

            form.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Memproses...';
            });
        })();
    </script>
@endonce

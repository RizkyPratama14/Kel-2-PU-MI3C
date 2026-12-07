{{--
    Task 8 [US-2002] — Komponen Notifikasi / Alert Penolakan Hapus & Sukses
    Dikerjakan oleh: Tri Wulan Dari Septia Anantha (Front End)

    Cara pakai di halaman manajemen unit (Ririn):
    @include('admin.cameras.partials.alert-notifications')
--}}

@once
    <link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">
@endonce

@if(session('success'))
    <div class="adm-alert adm-alert-success" role="status" aria-live="polite" id="admAlertSuccess">
        <div class="adm-alert-icon" aria-hidden="true">✅</div>
        <div class="adm-alert-body">
            <div class="adm-alert-title">Berhasil Diperbarui</div>
            <p class="adm-alert-message">{{ session('success') }}</p>
        </div>
        <button type="button" class="adm-alert-close" onclick="this.closest('.adm-alert').remove()" aria-label="Tutup notifikasi">&times;</button>
    </div>
@endif

@php
    $rejectionMessage = session('delete_error')
        ?? session('error')
        ?? ($errors->has('delete') ? $errors->first('delete') : null)
        ?? ($errors->has('camera') ? $errors->first('camera') : null);

    $otherError = !$rejectionMessage && $errors->any()
        ? $errors->first()
        : null;

    $finalError = $rejectionMessage ?? $otherError;
    $isDeleteRejection = (bool) (
        session('delete_error')
        || $errors->has('delete')
        || ($finalError && \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($finalError), ['hapus', 'transaksi', 'booking', 'aktif', 'disewa', 'tersewa']))
    );
@endphp

@if($finalError)
    <div class="adm-alert adm-alert-error" role="alert" aria-live="assertive" id="admAlertError">
        <div class="adm-alert-icon" aria-hidden="true">{{ $isDeleteRejection ? '🚫' : '⚠️' }}</div>
        <div class="adm-alert-body">
            <div class="adm-alert-title">
                {{ $isDeleteRejection ? 'Penghapusan Unit Kamera Ditolak' : 'Aksi Tidak Dapat Diproses' }}
            </div>
            <p class="adm-alert-message">{{ $finalError }}</p>

            @if($isDeleteRejection)
                <div class="adm-alert-hint">
                    <span>
                        💡 Unit yang masih memiliki transaksi atau booking aktif tidak dapat dihapus.
                        Selesaikan/batalkan transaksi terkait terlebih dahulu, atau ubah status unit menjadi <strong>Perbaikan</strong>.
                    </span>
                    @if(\Illuminate\Support\Facades\Route::has('admin.transactions.index'))
                        <a href="{{ route('admin.transactions.index') }}" class="adm-alert-link">
                            📋 Cek Daftar Transaksi
                        </a>
                    @endif
                </div>
            @endif
        </div>
        <button type="button" class="adm-alert-close" onclick="this.closest('.adm-alert').remove()" aria-label="Tutup peringatan">&times;</button>
    </div>
@endif

{{--
    Task 8 [US-2002] — Tombol Hapus Unit (Memicu Dialog Konfirmasi)
    Dikerjakan oleh: Tri Wulan Dari Septia Anantha (Front End)

    Cara pakai pada setiap baris/kartu unit kamera di halaman manajemen unit (Ririn):
    @include('admin.cameras.partials.delete-control', ['camera' => $camera])

    Jangan lupa sertakan modal konfirmasi satu kali di bagian bawah halaman:
    @include('admin.cameras.partials.delete-modal')
--}}

@once
    <link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">
@endonce

@php
    $resolvedDeleteAction = $deleteAction
        ?? (\Illuminate\Support\Facades\Route::has('admin.cameras.destroy')
            ? route('admin.cameras.destroy', $camera)
            : (\Illuminate\Support\Facades\Route::has('admin.units.destroy')
                ? route('admin.units.destroy', $camera)
                : url('/admin/cameras/' . ($camera->id ?? 0))));

    $activeCount = (int) ($activeBookingsCount ?? $camera->active_bookings_count ?? 0);
    $rawStatus = strtolower(trim((string) ($camera->status ?? 'tersedia')));
    $statusLabel = match ($rawStatus) {
        'disewa', 'tersewa' => 'Tersewa',
        'perbaikan'         => 'Perbaikan',
        default             => 'Tersedia',
    };
@endphp

<div style="display: inline-flex; flex-direction: column; align-items: flex-start; gap: 4px;">
    <button type="button"
            class="adm-btn-delete js-open-delete-modal"
            data-camera-id="{{ $camera->id ?? '' }}"
            data-camera-name="{{ $camera->nama ?? 'Unit Kamera' }}"
            data-camera-merek="{{ $camera->merek ?? '-' }}"
            data-camera-status="{{ $statusLabel }}"
            data-active-bookings="{{ $activeCount }}"
            data-delete-url="{{ $resolvedDeleteAction }}"
            aria-label="Hapus unit {{ $camera->nama ?? 'kamera' }}">
        <span aria-hidden="true">🗑️</span>
        <span>Hapus Unit</span>
    </button>

    @if($activeCount > 0)
        <span class="adm-lock-note" title="Unit ini memiliki transaksi aktif sehingga penghapusan akan ditolak oleh sistem.">
            🔒 {{ $activeCount }} transaksi aktif
        </span>
    @endif
</div>

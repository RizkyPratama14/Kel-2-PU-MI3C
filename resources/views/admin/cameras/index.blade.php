@extends('layouts.app')

@section('title', 'Kelola Unit Kamera - Admin Digicam Padang')

@section('content')
<section class="section">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
            <div>
                <h2 style="text-align: left; margin-bottom: 4px;">📷 Manajemen Unit Kamera</h2>
                <p style="color: var(--color-text-muted); margin: 0;">Tambah, ubah, dan kelola foto serta status unit kamera katalog.</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline">← Dashboard</a>
                <a href="{{ route('admin.cameras.create') }}" class="btn">+ Tambah Kamera</a>
            </div>
        </div>

        <div class="grid">
            @forelse($cameras as $camera)
                <div class="card">
                    <span class="badge {{ strtolower($camera->status) }}">{{ $camera->status }}</span>
                    <img src="{{ $camera->foto_url }}" alt="{{ $camera->nama }}"
                         onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'">
                    <h3>{{ $camera->nama }}</h3>
                    <div class="merek">{{ $camera->merek }} · Transaksi Aktif: {{ $camera->active_bookings_count ?? 0 }}</div>
                    <p class="harga">Rp {{ number_format($camera->harga_per_hari, 0, ',', '.') }} / hari</p>
                    <div style="padding: 0 20px 14px; font-size: 0.84rem; color: var(--color-text-muted);">
                        {{ \Illuminate\Support\Str::limit((string) $camera->deskripsi, 80) }}
                    </div>
                    <div style="display: flex; gap: 8px; padding: 0 20px 20px;">
                        <a href="{{ route('admin.cameras.edit', $camera) }}" class="btn btn-outline btn-sm" style="flex: 1; text-align: center; margin: 0;">✏️ Edit</a>
                        <form method="POST" action="{{ route('admin.cameras.destroy', $camera) }}" style="flex: 1;"
                              onsubmit="return confirm('Yakin ingin menghapus unit {{ $camera->nama }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm" style="width: 100%; margin: 0; background: #c0392b;">🗑️ Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <div style="grid-column: 1 / -1; text-align: center; padding: 48px; background: var(--color-bg-card); border-radius: var(--radius-lg); border: 1px dashed var(--color-border);">
                    <p style="color: var(--color-text-muted); margin-bottom: 16px;">Belum ada unit kamera di database.</p>
                    <a href="{{ route('admin.cameras.create') }}" class="btn">+ Tambah Kamera Pertama</a>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection

@extends('layouts.app')

@section('title', 'Edit Unit Kamera - Admin Digicam Padang')

@section('content')
<section class="section">
    <div class="container" style="max-width: 680px;">
        <div style="margin-bottom: 20px;">
            <a href="{{ route('admin.cameras.index') }}" style="color: var(--color-text-muted); text-decoration: none;">← Kembali ke Daftar Kamera</a>
        </div>

        <div style="background: var(--color-bg-card); border: 1px solid var(--color-border); border-radius: var(--radius-lg); padding: 28px;">
            <h2 style="text-align: left; margin-bottom: 20px;">✏️ Edit Unit: {{ $camera->nama }}</h2>

            <form method="POST" action="{{ route('admin.cameras.update', $camera) }}" enctype="multipart/form-data" class="form-box" style="max-width: 100%; padding: 0; border: none; background: transparent;">
                @csrf
                @method('PUT')

                <label for="nama">Nama Kamera *</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $camera->nama) }}" required>
                @error('nama') <div class="auth-error">{{ $message }}</div> @enderror

                <label for="merek">Merek *</label>
                <input type="text" id="merek" name="merek" value="{{ old('merek', $camera->merek) }}" required>
                @error('merek') <div class="auth-error">{{ $message }}</div> @enderror

                <label for="harga_per_hari">Harga Sewa / 24 Jam (Rp) *</label>
                <input type="number" id="harga_per_hari" name="harga_per_hari" value="{{ old('harga_per_hari', $camera->harga_per_hari) }}" min="1000" step="1000" required>
                @error('harga_per_hari') <div class="auth-error">{{ $message }}</div> @enderror

                <label for="status">Status Unit *</label>
                <select id="status" name="status" required>
                    <option value="Tersedia" @selected(old('status', $camera->status) === 'Tersedia')>Tersedia</option>
                    <option value="Perbaikan" @selected(old('status', $camera->status) === 'Perbaikan')>Perbaikan</option>
                    <option value="Tersewa" @selected(old('status', $camera->status) === 'Tersewa')>Tersewa</option>
                </select>
                @error('status') <div class="auth-error">{{ $message }}</div> @enderror

                <label for="deskripsi">Deskripsi & Daftar Tarif</label>
                <textarea id="deskripsi" name="deskripsi" rows="4">{{ old('deskripsi', $camera->deskripsi) }}</textarea>
                @error('deskripsi') <div class="auth-error">{{ $message }}</div> @enderror

                <div style="margin-top: 16px;">
                    <span style="display: block; font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 8px;">Foto Saat Ini:</span>
                    <img src="{{ $camera->foto_url }}" alt="{{ $camera->nama }}"
                         style="width: 180px; height: 120px; object-fit: cover; border-radius: var(--radius-md); border: 1px solid var(--color-border);"
                         onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'">
                </div>

                <label for="foto">Ganti Foto Kamera (Opsional · jpg, jpeg, png, webp · Maks 2 MB)</label>
                <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                @error('foto') <div class="auth-error">{{ $message }}</div> @enderror

                <button type="submit" class="btn" style="margin-top: 24px; width: 100%;">💾 Perbarui Unit Kamera</button>
            </form>
        </div>
    </div>
</section>
@endsection

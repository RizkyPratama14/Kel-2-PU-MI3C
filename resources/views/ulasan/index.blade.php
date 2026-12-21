@extends('layouts.app')
@section('title', 'Ulasan, Kritik & Saran - Digicam Padang')

@section('content')
<style>
    .ulasan-wrapper {
        max-width: 1120px;
        margin: 0 auto;
    }

    .ulasan-summary-bar {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 28px;
    }

    .ulasan-stat-pill {
        background: var(--color-bg-card);
        border: 1px solid var(--color-border);
        border-radius: var(--radius-full);
        padding: 10px 20px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        box-shadow: var(--shadow-sm);
        font-size: 0.9rem;
        color: var(--color-text-heading);
    }

    .ulasan-stat-pill strong {
        color: var(--color-accent-hover);
        font-size: 1.02rem;
    }

    .ulasan-filter-tabs {
        display: flex;
        justify-content: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 32px;
    }

    .ulasan-tab {
        padding: 8px 18px;
        border-radius: var(--radius-full);
        border: 1.5px solid var(--color-border);
        background: #FFFFFF;
        color: var(--color-text);
        font-size: 0.86rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .ulasan-tab:hover {
        border-color: var(--color-accent);
        color: var(--color-accent-hover);
        background: rgba(255, 127, 162, 0.08);
    }

    .ulasan-tab.active {
        background: linear-gradient(135deg, #FF7FA2, #E8658B);
        border-color: #E8658B;
        color: #FFFFFF;
        box-shadow: 0 4px 12px rgba(255, 127, 162, 0.3);
    }

    .ulasan-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
        gap: 22px;
        margin-bottom: 48px;
    }

    .ulasan-card {
        background: var(--color-bg-card);
        border: 1px solid var(--color-border);
        border-radius: var(--radius-lg);
        padding: 22px;
        box-shadow: var(--shadow-sm);
        display: flex;
        flex-direction: column;
        gap: 12px;
        transition: var(--transition);
    }

    .ulasan-card:hover {
        transform: translateY(-3px);
        border-color: var(--color-border-hover);
        box-shadow: var(--shadow-md);
    }

    .ulasan-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .ulasan-author {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ulasan-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #FF7FA2, #E8658B);
        color: #FFFFFF;
        font-weight: 700;
        font-size: 0.95rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ulasan-author-name {
        font-weight: 700;
        font-size: 0.94rem;
        color: var(--color-text-heading);
    }

    .ulasan-date {
        font-size: 0.76rem;
        color: var(--color-text-muted);
    }

    .ulasan-kategori-badge {
        padding: 4px 12px;
        border-radius: var(--radius-full);
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .ulasan-kategori-ulasan {
        background: rgba(255, 127, 162, 0.16);
        color: #B84068;
        border: 1px solid rgba(255, 127, 162, 0.35);
    }

    .ulasan-kategori-kritik {
        background: rgba(230, 126, 34, 0.14);
        color: #A8570B;
        border: 1px solid rgba(230, 126, 34, 0.3);
    }

    .ulasan-kategori-saran {
        background: rgba(45, 138, 95, 0.12);
        color: #23704B;
        border: 1px solid rgba(45, 138, 95, 0.28);
    }

    .ulasan-meta-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }

    .ulasan-stars {
        color: #F59E0B;
        font-size: 0.95rem;
        letter-spacing: 1px;
    }

    .ulasan-camera-tag {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #FAF6ED;
        border: 1px solid rgba(255, 127, 162, 0.24);
        border-radius: var(--radius-full);
        padding: 3px 10px;
        font-size: 0.76rem;
        font-weight: 600;
        color: var(--color-text);
    }

    .ulasan-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: var(--color-text-heading);
        margin: 0;
    }

    .ulasan-body {
        font-size: 0.9rem;
        line-height: 1.65;
        color: var(--color-text);
        margin: 0;
    }

    .ulasan-empty {
        text-align: center;
        padding: 52px 24px;
        background: var(--color-bg-card);
        border: 1.5px dashed var(--color-border);
        border-radius: var(--radius-lg);
        margin-bottom: 44px;
    }

    .ulasan-form-card {
        max-width: 720px;
        margin: 0 auto;
        background: #FFFFFF;
        border: 1px solid rgba(255, 127, 162, 0.28);
        border-radius: 20px;
        padding: 30px 28px;
        box-shadow: 0 8px 30px rgba(255, 127, 162, 0.12);
    }

    .ulasan-star-picker {
        display: inline-flex;
        gap: 6px;
        flex-direction: row-reverse;
    }

    .ulasan-star-picker input {
        display: none;
    }

    .ulasan-star-picker label {
        font-size: 1.65rem;
        color: #E2D4D8;
        cursor: pointer;
        transition: color 0.15s ease, transform 0.15s ease;
        margin: 0;
    }

    .ulasan-star-picker label:hover,
    .ulasan-star-picker label:hover ~ label,
    .ulasan-star-picker input:checked ~ label {
        color: #F59E0B;
        transform: scale(1.06);
    }

    .ulasan-field-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }

    @media (max-width: 640px) {
        .ulasan-field-grid {
            grid-template-columns: 1fr;
        }
        .ulasan-form-card {
            padding: 22px 18px;
        }
    }
</style>

<section class="section" style="padding-top: 28px;">
    <div class="container ulasan-wrapper">
        <h2>Ulasan, Kritik & Saran</h2>
        <p class="sub" style="margin-bottom: 24px;">
            Pengalaman nyata dari penyewa @digicampadang_. Sampaikan ulasan kamera atau kritik & saran Anda agar layanan kami semakin baik.
        </p>

        {{-- Ringkasan Rating & Jumlah Testimoni --}}
        <div class="ulasan-summary-bar">
            <div class="ulasan-stat-pill">
                <span>⭐ Rata-rata Rating:</span>
                <strong>{{ $rata_rating !== null ? number_format($rata_rating, 1) . ' / 5.0' : 'Belum ada rating' }}</strong>
            </div>
            <div class="ulasan-stat-pill">
                <span>💬 Total Testimoni & Masukan:</span>
                <strong>{{ $total }}</strong>
            </div>
            <a href="#form-ulasan" class="btn" style="padding: 10px 20px; border-radius: 9999px; font-size: 0.86rem;">
                ✍️ Tulis Ulasan / Saran
            </a>
        </div>

        {{-- Filter Kategori --}}
        @php
            $activeKategori = request('kategori');
        @endphp
        <div class="ulasan-filter-tabs">
            <a href="{{ route('ulasan.index') }}" class="ulasan-tab {{ empty($activeKategori) ? 'active' : '' }}">Semua</a>
            <a href="{{ route('ulasan.index', ['kategori' => 'ulasan']) }}" class="ulasan-tab {{ $activeKategori === 'ulasan' ? 'active' : '' }}">⭐ Ulasan Kamera</a>
            <a href="{{ route('ulasan.index', ['kategori' => 'kritik']) }}" class="ulasan-tab {{ $activeKategori === 'kritik' ? 'active' : '' }}">💬 Kritik</a>
            <a href="{{ route('ulasan.index', ['kategori' => 'saran']) }}" class="ulasan-tab {{ $activeKategori === 'saran' ? 'active' : '' }}">💡 Saran</a>
        </div>

        {{-- Daftar Testimoni Pelanggan --}}
        @if($reviews->isEmpty())
            <div class="ulasan-empty">
                <div style="font-size: 2.8rem; margin-bottom: 10px;">🌸</div>
                <h3 style="margin: 0 0 8px; color: var(--color-text-heading);">Belum Ada Testimoni</h3>
                <p style="color: var(--color-text-muted); max-width: 440px; margin: 0 auto 18px; font-size: 0.92rem;">
                    Belum ada ulasan atau masukan yang ditampilkan untuk kategori ini. Jadilah penyewa pertama yang membagikan pengalamanmu!
                </p>
                <a href="#form-ulasan" class="btn btn-outline" style="font-size: 0.86rem;">✍️ Kirim Ulasan / Kritik & Saran</a>
            </div>
        @else
            <div class="ulasan-grid">
                @foreach($reviews as $review)
                    @php
                        $nama = $review->user->name ?? 'Penyewa Digicam';
                        $inisial = strtoupper(mb_substr($nama, 0, 1));
                        $kategoriClass = match ($review->kategori) {
                            'kritik' => 'ulasan-kategori-kritik',
                            'saran'  => 'ulasan-kategori-saran',
                            default  => 'ulasan-kategori-ulasan',
                        };
                    @endphp
                    <article class="ulasan-card">
                        <div class="ulasan-card-head">
                            <div class="ulasan-author">
                                <span class="ulasan-avatar" aria-hidden="true">{{ $inisial }}</span>
                                <div>
                                    <div class="ulasan-author-name">{{ $nama }}</div>
                                    <div class="ulasan-date">
                                        {{ $review->created_at ? $review->created_at->setTimezone('Asia/Jakarta')->translatedFormat('d M Y') : '-' }}
                                    </div>
                                </div>
                            </div>
                            <span class="ulasan-kategori-badge {{ $kategoriClass }}">
                                {{ ucfirst($review->kategori) }}
                            </span>
                        </div>

                        @if($review->rating || $review->camera)
                            <div class="ulasan-meta-row">
                                @if($review->rating)
                                    <div class="ulasan-stars" aria-label="Rating {{ $review->rating }} dari 5">
                                        {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', max(0, 5 - $review->rating)) }}
                                    </div>
                                @endif

                                @if($review->camera)
                                    <span class="ulasan-camera-tag">
                                        📷 {{ $review->camera->nama }}
                                    </span>
                                @endif
                            </div>
                        @endif

                        @if($review->judul)
                            <h3 class="ulasan-title">{{ $review->judul }}</h3>
                        @endif

                        <p class="ulasan-body">{{ $review->isi_pesan }}</p>
                    </article>
                @endforeach
            </div>
        @endif

        {{-- Form Pengiriman Kritik, Saran & Ulasan --}}
        <div id="form-ulasan" class="ulasan-form-card">
            <div style="margin-bottom: 20px;">
                <h3 style="margin: 0 0 6px; font-size: 1.25rem; color: var(--color-text-heading);">
                    💌 Kirim Ulasan, Kritik & Saran
                </h3>
                <p style="margin: 0; font-size: 0.88rem; color: var(--color-text-muted);">
                    Masukan Anda sangat berarti untuk meningkatkan kualitas unit kamera dan pelayanan kami.
                </p>
            </div>

            @if(session('success'))
                <div style="background: rgba(45, 138, 95, 0.12); border: 1px solid rgba(45, 138, 95, 0.35); color: #23704B; padding: 12px 16px; border-radius: 12px; margin-bottom: 18px; font-size: 0.88rem;">
                    ✅ {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div style="background: rgba(231, 76, 60, 0.12); border: 1px solid rgba(231, 76, 60, 0.35); color: var(--color-error); padding: 12px 16px; border-radius: 12px; margin-bottom: 18px; font-size: 0.86rem;">
                    <strong>⚠️ Mohon periksa kembali isian Anda:</strong>
                    <ul style="margin: 6px 0 0 18px; padding: 0;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @guest
                <div style="text-align: center; padding: 26px 18px; background: #FAF6ED; border: 1px dashed var(--color-border); border-radius: 14px;">
                    <div style="font-size: 2.2rem; margin-bottom: 8px;">🔒</div>
                    <p style="margin: 0 0 16px; color: var(--color-text); font-size: 0.92rem;">
                        Silakan masuk ke akun penyewa terlebih dahulu untuk mengirimkan ulasan, kritik, atau saran.
                    </p>
                    <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                        <a href="{{ route('login') }}" class="btn" style="min-width: 140px;">🔑 Masuk</a>
                        <a href="{{ route('register') }}" class="btn btn-outline" style="min-width: 140px;">📝 Daftar</a>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('ulasan.store') }}" id="reviewForm">
                    @csrf

                    <div style="background: #FAF6ED; border: 1px solid rgba(255, 127, 162, 0.22); border-radius: 12px; padding: 10px 14px; margin-bottom: 16px; font-size: 0.86rem; color: var(--color-text);">
                        Mengirim sebagai: <strong style="color: var(--color-text-heading);">{{ Auth::user()->name }}</strong>
                    </div>

                    <div class="ulasan-field-grid" style="margin-bottom: 14px;">
                        <div>
                            <label for="kategori" style="font-weight: 600; font-size: 0.86rem; display: block; margin-bottom: 6px;">
                                Kategori Pesan <span class="required-mark">*</span>
                            </label>
                            <select id="kategori" name="kategori" required
                                    style="width: 100%; border-radius: 12px; padding: 11px 14px; border: 1px solid rgba(255, 127, 162, 0.35); background: #FFFDFE;">
                                <option value="ulasan" @selected(old('kategori', 'ulasan') === 'ulasan')>⭐ Ulasan Kamera</option>
                                <option value="kritik" @selected(old('kategori') === 'kritik')>💬 Kritik</option>
                                <option value="saran" @selected(old('kategori') === 'saran')>💡 Saran</option>
                            </select>
                            @error('kategori')
                                <div class="auth-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="camera_id" style="font-weight: 600; font-size: 0.86rem; display: block; margin-bottom: 6px;">
                                Unit Kamera <span class="optional-mark">(Opsional)</span>
                            </label>
                            <select id="camera_id" name="camera_id"
                                    style="width: 100%; border-radius: 12px; padding: 11px 14px; border: 1px solid rgba(255, 127, 162, 0.35); background: #FFFDFE;">
                                <option value="">-- Umum / Semua Unit --</option>
                                @foreach(($cameras ?? collect()) as $cam)
                                    <option value="{{ $cam->id }}" @selected((string) old('camera_id') === (string) $cam->id)>
                                        {{ $cam->nama }} ({{ $cam->merek }})
                                    </option>
                                @endforeach
                            </select>
                            @error('camera_id')
                                <div class="auth-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div id="ratingFieldWrapper" style="margin-bottom: 14px;">
                        <label style="font-weight: 600; font-size: 0.86rem; display: block; margin-bottom: 6px;">
                            Rating Bintang <span id="ratingRequiredMark" class="required-mark">*</span>
                            <span id="ratingOptionalHint" class="optional-mark" style="display: none;">(Opsional untuk kritik/saran)</span>
                        </label>
                        <div class="ulasan-star-picker" role="radiogroup" aria-label="Pilih Rating Bintang">
                            @for($star = 5; $star >= 1; $star--)
                                <input type="radio" id="star-{{ $star }}" name="rating" value="{{ $star }}" @checked((int) old('rating', 5) === $star)>
                                <label for="star-{{ $star }}" title="{{ $star }} Bintang">★</label>
                            @endfor
                        </div>
                        @error('rating')
                            <div class="auth-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div style="margin-bottom: 14px;">
                        <label for="judul" style="font-weight: 600; font-size: 0.86rem; display: block; margin-bottom: 6px;">
                            Judul Singkat <span class="optional-mark">(Opsional)</span>
                        </label>
                        <input type="text" id="judul" name="judul" maxlength="120"
                               value="{{ old('judul') }}"
                               placeholder="Contoh: Kamera sangat mulus dan bersih!"
                               style="width: 100%; border-radius: 12px; padding: 11px 14px; border: 1px solid rgba(255, 127, 162, 0.35); background: #FFFDFE;">
                        @error('judul')
                            <div class="auth-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div style="margin-bottom: 18px;">
                        <label for="isi_pesan" style="font-weight: 600; font-size: 0.86rem; display: block; margin-bottom: 6px;">
                            Isi Ulasan / Kritik & Saran <span class="required-mark">*</span>
                        </label>
                        <textarea id="isi_pesan" name="isi_pesan" rows="4" required minlength="10" maxlength="2000"
                                  placeholder="Tuliskan pengalaman sewa kamera, kritik, atau saran Anda (minimal 10 karakter)..."
                                  style="width: 100%; border-radius: 12px; padding: 12px 14px; border: 1px solid rgba(255, 127, 162, 0.35); background: #FFFDFE; resize: vertical;">{{ old('isi_pesan') }}</textarea>
                        @error('isi_pesan')
                            <div class="auth-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn"
                            style="width: 100%; border-radius: 25px; padding: 13px; font-weight: 700; font-size: 0.95rem; background: #FF7FA2; color: #FFFFFF; box-shadow: 0 4px 14px rgba(255, 127, 162, 0.35);">
                        💌 Kirim Masukan Sekarang
                    </button>
                </form>

                <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const kategoriEl = document.getElementById('kategori');
                    const reqMark = document.getElementById('ratingRequiredMark');
                    const optHint = document.getElementById('ratingOptionalHint');

                    function toggleRatingHint() {
                        if (!kategoriEl) return;
                        const isUlasan = kategoriEl.value === 'ulasan';
                        if (reqMark) reqMark.style.display = isUlasan ? 'inline' : 'none';
                        if (optHint) optHint.style.display = isUlasan ? 'none' : 'inline';
                    }

                    if (kategoriEl) {
                        kategoriEl.addEventListener('change', toggleRatingHint);
                        toggleRatingHint();
                    }
                });
                </script>
            @endguest
        </div>
    </div>
</section>
@endsection

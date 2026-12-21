@extends('layouts.app')
@section('title', 'Aturan Sewa - Digicam Padang')

@section('content')
<section class="section">
    <div class="container">
        <h2>Aturan Sewa</h2>
        <p class="sub">Harap membaca dan memahami syarat serta aturan sewa sebelum melakukan pemesanan di @digicampadang_.</p>

        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-bottom: 36px;">
            <a href="https://instagram.com/digicampadang_" target="_blank" rel="noopener" class="btn btn-outline" style="font-size: 0.88rem; display: inline-flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <defs>
                        <linearGradient id="ig-gradient" x1="0%" y1="100%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#feda75"/>
                            <stop offset="25%" stop-color="#fa7e1e"/>
                            <stop offset="50%" stop-color="#d62976"/>
                            <stop offset="75%" stop-color="#962fbf"/>
                            <stop offset="100%" stop-color="#4f5bd5"/>
                        </linearGradient>
                    </defs>
                    <path fill="url(#ig-gradient)" d="M12 2.2c3.2 0 3.6 0 4.8.1 3.3.1 4.8 1.7 4.9 4.9.1 1.3.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.8-4.9 4.9-1.3.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-3.3-.1-4.8-1.7-4.9-4.9C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8C2.4 3.9 3.9 2.4 7.2 2.3 8.4 2.2 8.8 2.2 12 2.2zM12 0C8.7 0 8.3 0 7.1.1 2.7.3.3 2.7.1 7.1 0 8.3 0 8.7 0 12s0 3.7.1 4.9c.2 4.4 2.6 6.8 7 7 1.2.1 1.6.1 4.9.1s3.7 0 4.9-.1c4.4-.2 6.8-2.6 7-7 .1-1.2.1-1.6.1-4.9s0-3.7-.1-4.9c-.2-4.4-2.6-6.8-7-7C15.7 0 15.3 0 12 0zm0 5.8a6.2 6.2 0 1 0 0 12.4 6.2 6.2 0 0 0 0-12.4zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.4-11.8a1.44 1.44 0 1 0 0 2.88 1.44 1.44 0 0 0 0-2.88z"/>
                </svg>
                Instagram: @digicampadang_
            </a>
            <a href="https://wa.me/6283181125461" target="_blank" rel="noopener" class="btn btn-wa" style="font-size: 0.88rem;">
                💬 WhatsApp: +62 831-8112-5461
            </a>
        </div>

        <ol class="rules">
            <li>
                <strong>1. Waktu Penyewaan</strong>
                Penyewaan berlaku sesuai durasi yang dipilih, yaitu 3 jam, 6 jam, 12 jam, 24 jam, atau lebih sesuai kesepakatan dan paket yang tersedia.
            </li>

            <li>
                <strong>2. Keterlambatan Pengembalian</strong>
                Toleransi keterlambatan adalah 30 menit. Apabila melewati batas toleransi, penyewa akan dikenakan denda keterlambatan:
                <br><span style="color: var(--color-gold); font-weight: 600;">⏱️ Tiap 60 menit: Denda Rp 15.000.</span>
            </li>

            <li>
                <strong>3. Penambahan Durasi Sewa</strong>
                Apabila ingin menambah durasi sewa, harap konfirmasi terlebih dahulu dan akan dikenakan biaya sebesar <strong>Rp 10.000 per jam</strong> (berlaku kelipatan, selama jadwal unit masih memungkinkan).
            </li>

            <li>
                <strong>4. Pembayaran & Penguncian Jadwal</strong>
                Pembayaran dilakukan dengan DP sebesar <strong>50%</strong> terlebih dahulu untuk mengunci tanggal dan jam sewa kamera.
            </li>

            <li>
                <strong>5. Jaminan Penyewaan</strong>
                Penyewa wajib menitipkan identitas asli yang masih berlaku (KTP atau KTM) sebagai jaminan selama masa penyewaan.
            </li>

            <li>
                <strong>6. Tanggung Jawab Penyewa</strong>
                Penyewa bertanggung jawab penuh atas kamera selama masa sewa. Jika terjadi kerusakan, lecet berat, atau kehilangan komponen/unit, penyewa wajib mengganti sesuai nilai kerugian yang timbul.
            </li>

            <li>
                <strong>7. Kelengkapan Unit Kamera</strong>
                Setiap kamera yang disewa sudah termasuk paket lengkap:
                <ul>
                    <li>Unit Kamera</li>
                    <li>Memory Card / SD Card</li>
                    <li>Pouch / Tas Pelindung Kamera</li>
                    <li>Baterai & Charger Baterai Kamera</li>
                    <li>Card Reader (OTG) untuk transfer file foto</li>
                </ul>
                <p style="margin-top: 8px; color: var(--color-text-muted); font-size: 0.88rem;">
                    Harap mengembalikan seluruh perlengkapan dalam kondisi bersih, lengkap, dan berfungsi normal.
                </p>
            </li>

            <li>
                <strong>8. Kebijakan Pembatalan Sewa</strong>
                Apabila terjadi pembatalan sepihak dari penyewa, uang muka (DP) yang telah dibayarkan tidak dapat dikembalikan (hangus).
            </li>

            <li>
                <strong>9. Reschedule / Perubahan Jadwal</strong>
                Perubahan jadwal sewa (reschedule) diperbolehkan dengan konfirmasi paling lambat <strong>H-1</strong> sebelum waktu sewa, disesuaikan dengan ketersediaan unit.
            </li>
            <li>
                <strong>10. Durasi Sewa yang Lebih Lama</strong>
                Untuk durasi sewa lebih dari 3 hari, silakan hubungi Admin melalui WhatsApp untuk mendapatkan informasi ketersediaan jadwal dan penawaran harga khusus 
            </li>
        </ol>

        <div class="info-banner" style="margin-top: 40px;">
            <span class="info-banner-icon">💬</span>
            <div class="info-banner-content">
                <p><strong>Ada pertanyaan mengenai aturan sewa?</strong></p>
                <p>Hubungi admin kami di WhatsApp <a href="https://wa.me/6283181125461" target="_blank" rel="noopener">+62 831-8112-5461</a> atau DM Instagram <a href="https://instagram.com/digicampadang_" target="_blank" rel="noopener">@digicampadang_</a>.</p>
            </div>
        </div>
    </div>
</section>
@endsection
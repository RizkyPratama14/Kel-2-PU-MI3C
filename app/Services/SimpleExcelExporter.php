<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;

/**
 * US-2004: Generator laporan Excel (.csv dengan UTF-8 BOM, kompatibel Microsoft Excel
 * tanpa dependensi eksternal) untuk ekspor rekap transaksi, per penyewa, dan per kamera.
 */
class SimpleExcelExporter
{
    /**
     * Hasilkan konten CSV siap buka di Microsoft Excel dari array hasil ReportService.
     */
    public function generateTransactionReport(array $report, string $generatedBy = 'Owner'): string
    {
        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM agar Microsoft Excel langsung membaca karakter Indonesia dengan benar
        fwrite($handle, "\xEF\xBB\xBF");

        $nowLabel = now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB';

        $writeRow = function (array $fields) use ($handle): void {
            $sanitized = array_map(fn ($value) => $this->sanitizeCell($value), $fields);
            fputcsv($handle, $sanitized);
        };

        // ── Header Ringkasan Laporan ────────────────────────────────────────
        $writeRow(['LAPORAN TRANSAKSI PENYEWAAN - DIGICAM PADANG']);
        $writeRow(['Periode', $report['label'] ?? '-']);
        $writeRow(['Tipe Laporan', strtoupper((string) ($report['periode'] ?? '-'))]);
        $writeRow(['Dicetak Oleh', $generatedBy]);
        $writeRow(['Waktu Cetak', $nowLabel]);
        $writeRow(['Total Transaksi Valid', (int) ($report['total_transaksi'] ?? 0)]);
        $writeRow(['Total Durasi (Jam)', (int) ($report['total_durasi_jam'] ?? 0)]);
        $writeRow(['Total Pendapatan (Rp)', (int) ($report['total_pendapatan'] ?? 0)]);
        $writeRow([]);

        // ── US-2005: Rekap per Penyewa (Perorangan) ─────────────────────────
        $writeRow(['REKAP PER PENYEWA (PERORANGAN)']);
        $writeRow(['No', 'Nama Penyewa', 'Email', 'No. WhatsApp', 'Jumlah Sewa', 'Total Durasi (Jam)', 'Unit Disewa', 'Total Pendapatan (Rp)']);

        $perPenyewa = $report['per_penyewa'] ?? [];
        if (empty($perPenyewa)) {
            $writeRow(['-', 'Belum ada data transaksi penyewa pada periode ini']);
        } else {
            foreach ($perPenyewa as $index => $row) {
                $writeRow([
                    $index + 1,
                    $row['nama_penyewa'] ?? '-',
                    $row['email'] ?? '-',
                    $row['no_whatsapp'] ?? '-',
                    (int) ($row['jumlah_sewa'] ?? 0),
                    (int) ($row['total_durasi_jam'] ?? 0),
                    ! empty($row['unit_disewa']) ? implode('; ', $row['unit_disewa']) : '-',
                    (int) ($row['total_pendapatan'] ?? 0),
                ]);
            }
        }
        $writeRow([]);

        // ── US-2005: Rincian per Unit Kamera ────────────────────────────────
        $writeRow(['RINCIAN PER UNIT KAMERA']);
        $writeRow(['No', 'Nama Kamera', 'Merek', 'Jumlah Sewa', 'Total Durasi (Jam)', 'Total Pendapatan (Rp)']);

        $perKamera = $report['per_kamera'] ?? [];
        if (empty($perKamera)) {
            $writeRow(['-', 'Belum ada data rincian unit kamera pada periode ini']);
        } else {
            foreach ($perKamera as $index => $row) {
                $writeRow([
                    $index + 1,
                    $row['nama_kamera'] ?? '-',
                    $row['merek'] ?? '-',
                    (int) ($row['jumlah_sewa'] ?? 0),
                    (int) ($row['total_durasi_jam'] ?? 0),
                    (int) ($row['total_pendapatan'] ?? 0),
                ]);
            }
        }
        $writeRow([]);

        // ── Daftar Transaksi Detail ─────────────────────────────────────────
        $writeRow(['DAFTAR TRANSAKSI DETAIL']);
        $writeRow(['No', 'Kode Booking', 'Penyewa', 'Unit Kamera', 'Mulai Sewa', 'Selesai Sewa', 'Durasi (Jam)', 'Metode Pembayaran', 'Status Booking', 'Nominal (Rp)']);

        $transaksi = $report['transaksi'] ?? collect();
        if (count($transaksi) === 0) {
            $writeRow(['-', 'Tidak ada transaksi valid pada periode ini']);
        } else {
            $no = 1;
            foreach ($transaksi as $booking) {
                /** @var Booking $booking */
                $mulai = $booking->mulai_at
                    ? Carbon::parse($booking->mulai_at)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i')
                    : '-';
                $selesai = $booking->selesai_at
                    ? Carbon::parse($booking->selesai_at)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i')
                    : '-';

                $writeRow([
                    $no++,
                    $booking->kode_booking ?? '-',
                    $booking->user->name ?? '-',
                    $booking->unit->nama ?? ('Unit #' . $booking->unit_id),
                    $mulai,
                    $selesai,
                    (int) ($booking->durasi_jam ?? 0),
                    $this->formatMetode($booking->metode_pembayaran ?? null),
                    $booking->status_booking ?? '-',
                    (int) ($booking->estimasi_harga ?? 0),
                ]);
            }
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

    private function formatMetode(?string $metode): string
    {
        return match (strtolower((string) $metode)) {
            'bank_transfer', 'transfer_bank' => 'Transfer Bank',
            'e_wallet'                       => 'E-Wallet',
            'dana'                           => 'DANA',
            'ovo'                            => 'OVO',
            'gopay'                          => 'GoPay',
            'cod'                            => 'COD',
            ''                               => '-',
            default                          => ucwords(str_replace('_', ' ', (string) $metode)),
        };
    }

    /**
     * Cegah CSV formula injection pada nilai string sambil menjaga tipe numerik.
     */
    private function sanitizeCell(mixed $value): string|int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'" . $str;
        }

        return $str;
    }
}

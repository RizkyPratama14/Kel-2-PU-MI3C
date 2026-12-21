<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;

/**
 * US-2004: Generator PDF murni PHP (PDF 1.4, tanpa dependensi eksternal)
 * untuk ekspor laporan rekap transaksi Digicam Padang.
 */
class SimplePdfExporter
{
    // A4 Landscape (point): 841.89 x 595.28
    private const PAGE_W = 841.89;
    private const PAGE_H = 595.28;
    private const MARGIN_X = 36.0;
    private const MARGIN_TOP = 36.0;
    private const MARGIN_BOTTOM = 42.0;

    /**
     * Hasilkan binary string PDF 1.4 dari array hasil ReportService.
     */
    public function generateTransactionReport(array $report, string $generatedBy = 'Owner'): string
    {
        $pages = [];
        $currentStream = '';
        $y = self::PAGE_H - self::MARGIN_TOP;

        $contentW = self::PAGE_W - (2 * self::MARGIN_X);
        $nowLabel = now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB';

        // Definisi kolom tabel transaksi
        $columns = [
            ['label' => 'No',           'w' => 28,  'align' => 'C'],
            ['label' => 'Kode Booking', 'w' => 98,  'align' => 'L'],
            ['label' => 'Penyewa',      'w' => 115, 'align' => 'L'],
            ['label' => 'Unit Kamera',  'w' => 122, 'align' => 'L'],
            ['label' => 'Mulai Sewa',   'w' => 98,  'align' => 'L'],
            ['label' => 'Durasi',       'w' => 48,  'align' => 'C'],
            ['label' => 'Metode',       'w' => 82,  'align' => 'L'],
            ['label' => 'Status',       'w' => 88,  'align' => 'C'],
            ['label' => 'Nominal (Rp)', 'w' => 91,  'align' => 'R'],
        ];

        $startPage = function () use (&$currentStream, &$y, $contentW, $report, $generatedBy, $nowLabel) {
            $currentStream = '';
            $y = self::PAGE_H - self::MARGIN_TOP;

            // Header bar pink lembut
            $currentStream .= $this->rect(self::MARGIN_X, $y - 44, $contentW, 44, [0.99, 0.90, 0.93], [1.0, 0.50, 0.64]);
            $currentStream .= $this->text(self::MARGIN_X + 14, $y - 18, 'LAPORAN TRANSAKSI PENYEWAAN — DIGICAM PADANG', 13, true, [0.18, 0.11, 0.08]);
            $currentStream .= $this->text(
                self::MARGIN_X + 14,
                $y - 34,
                'Periode: ' . ($report['label'] ?? '-') . '  |  Tipe: ' . strtoupper((string) ($report['periode'] ?? '-')) . '  |  Dicetak: ' . $nowLabel . '  |  Oleh: ' . $generatedBy,
                8.5,
                false,
                [0.35, 0.25, 0.22]
            );
            $y -= 58;
        };

        $drawTableHeader = function () use (&$currentStream, &$y, $columns, $contentW) {
            $rowH = 22;
            $currentStream .= $this->rect(self::MARGIN_X, $y - $rowH, $contentW, $rowH, [1.0, 0.50, 0.64], [0.91, 0.40, 0.55]);
            $x = self::MARGIN_X;
            foreach ($columns as $col) {
                $currentStream .= $this->cellText($x, $y - 14.5, $col['w'], $col['label'], 8.5, true, [1, 1, 1], $col['align']);
                $x += $col['w'];
            }
            $y -= $rowH;
        };

        // Halaman 1: header + ringkasan KPI
        $startPage();

        $kpiW = ($contentW - 24) / 4;
        $kpis = [
            ['Total Transaksi', (string) ($report['total_transaksi'] ?? 0) . ' Transaksi'],
            ['Total Pendapatan', 'Rp ' . number_format((int) ($report['total_pendapatan'] ?? 0), 0, ',', '.')],
            ['Total Durasi Sewa', (string) ($report['total_durasi_jam'] ?? 0) . ' Jam'],
            ['Rata-rata / Transaksi', 'Rp ' . number_format((int) ($report['rata_rata_nilai'] ?? 0), 0, ',', '.')],
        ];
        foreach ($kpis as $idx => [$kLabel, $kValue]) {
            $kx = self::MARGIN_X + $idx * ($kpiW + 8);
            $currentStream .= $this->rect($kx, $y - 40, $kpiW, 40, [0.99, 0.98, 0.97], [0.95, 0.72, 0.79]);
            $currentStream .= $this->text($kx + 10, $y - 14, $kLabel, 7.5, false, [0.54, 0.45, 0.41]);
            $currentStream .= $this->text($kx + 10, $y - 30, $kValue, 11, true, [0.18, 0.11, 0.08]);
        }
        $y -= 54;

        $drawTableHeader();

        $rows = $report['transaksi'] ?? collect();
        $rowH = 20;

        if (count($rows) === 0) {
            $currentStream .= $this->rect(self::MARGIN_X, $y - 28, $contentW, 28, [1, 1, 1], [0.90, 0.84, 0.86]);
            $currentStream .= $this->cellText(self::MARGIN_X, $y - 18, $contentW, 'Tidak ada transaksi yang sesuai filter periode ini.', 9, false, [0.54, 0.45, 0.41], 'C');
            $y -= 28;
        } else {
            $i = 1;
            foreach ($rows as $tx) {
                if ($y - $rowH < self::MARGIN_BOTTOM + 24) {
                    $pages[] = $currentStream;
                    $startPage();
                    $drawTableHeader();
                }

                $fill = ($i % 2 === 0) ? [0.99, 0.97, 0.98] : [1, 1, 1];
                $currentStream .= $this->rect(self::MARGIN_X, $y - $rowH, $contentW, $rowH, $fill, [0.92, 0.86, 0.88]);

                $mulaiLabel = ! empty($tx->mulai_at)
                    ? Carbon::parse($tx->mulai_at)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i')
                    : '-';

                $metode = ucwords(str_replace('_', ' ', (string) ($tx->metode_pembayaran ?? '-')));

                $values = [
                    (string) $i,
                    $this->truncate((string) ($tx->kode_booking ?? '-'), 18),
                    $this->truncate((string) ($tx->user->name ?? '-'), 22),
                    $this->truncate((string) ($tx->unit->nama ?? ('Unit #' . ($tx->unit_id ?? '-'))), 23),
                    $mulaiLabel,
                    (string) ($tx->durasi_jam ?? 0) . ' jam',
                    $this->truncate($metode, 14),
                    $this->truncate((string) ($tx->status_booking ?? '-'), 16),
                    number_format((int) ($tx->estimasi_harga ?? 0), 0, ',', '.'),
                ];

                $x = self::MARGIN_X;
                foreach ($columns as $idx => $col) {
                    $currentStream .= $this->cellText($x, $y - 13, $col['w'], $values[$idx], 8, false, [0.22, 0.16, 0.15], $col['align']);
                    $x += $col['w'];
                }

                $y -= $rowH;
                $i++;
            }

            // Baris total
            if ($y - 24 < self::MARGIN_BOTTOM + 16) {
                $pages[] = $currentStream;
                $startPage();
            }
            $currentStream .= $this->rect(self::MARGIN_X, $y - 22, $contentW, 22, [0.99, 0.90, 0.93], [0.95, 0.72, 0.79]);
            $currentStream .= $this->text(self::MARGIN_X + 10, $y - 14.5, 'TOTAL KESELURUHAN (' . (int) ($report['total_transaksi'] ?? 0) . ' Transaksi)', 8.5, true, [0.18, 0.11, 0.08]);
            $currentStream .= $this->cellText(
                self::MARGIN_X + $contentW - 91,
                $y - 14.5,
                91,
                'Rp ' . number_format((int) ($report['total_pendapatan'] ?? 0), 0, ',', '.'),
                8.5,
                true,
                [0.18, 0.11, 0.08],
                'R'
            );
        }

        $pages[] = $currentStream;

        // Tambahkan footer nomor halaman pada setiap halaman
        $totalPages = count($pages);
        foreach ($pages as $idx => $stream) {
            $pageNum = $idx + 1;
            $stream .= $this->text(self::MARGIN_X, 20, 'Digicam Padang — Laporan Resmi Sistem Penyewaan Kamera', 7.5, false, [0.55, 0.46, 0.43]);
            $stream .= $this->cellText(self::MARGIN_X, 20, $contentW, "Halaman {$pageNum} / {$totalPages}", 7.5, false, [0.55, 0.46, 0.43], 'R');
            $pages[$idx] = $stream;
        }

        return $this->assemblePdf($pages);
    }

    /**
     * Merangkai array stream konten halaman menjadi file PDF 1.4 valid.
     */
    private function assemblePdf(array $pageStreams): string
    {
        $objects = [];

        // Object 1: Catalog
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        // Object 2: Pages (diisi setelah ID halaman diketahui)
        $objects[2] = '';
        // Object 3: Font Helvetica
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        // Object 4: Font Helvetica-Bold
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pageIds = [];
        $nextId = 5;

        foreach ($pageStreams as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;

            $len = strlen($stream);
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}\nendstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_W,
                self::PAGE_H,
                $contentId
            );
            $pageIds[] = "{$pageId} 0 R";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageIds) . '] /Count ' . count($pageIds) . ' >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function rect(float $x, float $y, float $w, float $h, array $fillRgb, array $strokeRgb): string
    {
        return sprintf(
            "%.3F %.3F %.3F rg %.3F %.3F %.3F RG 0.6 w %.2F %.2F %.2F %.2F re B\n",
            $fillRgb[0], $fillRgb[1], $fillRgb[2],
            $strokeRgb[0], $strokeRgb[1], $strokeRgb[2],
            $x, $y, $w, $h
        );
    }

    private function text(float $x, float $y, string $str, float $size, bool $bold, array $rgb): string
    {
        $font = $bold ? 'F2' : 'F1';
        $escaped = $this->escapePdfText($str);

        return sprintf(
            "BT %.3F %.3F %.3F rg /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
            $rgb[0], $rgb[1], $rgb[2],
            $font, $size,
            $x, $y,
            $escaped
        );
    }

    private function cellText(float $x, float $y, float $cellW, string $str, float $size, bool $bold, array $rgb, string $align = 'L'): string
    {
        $pad = 5.0;
        $estW = strlen($this->sanitizeAscii($str)) * ($size * 0.52);

        $tx = match ($align) {
            'C' => $x + max($pad, ($cellW - $estW) / 2),
            'R' => $x + max($pad, $cellW - $estW - $pad),
            default => $x + $pad,
        };

        return $this->text($tx, $y, $str, $size, $bold, $rgb);
    }

    private function escapePdfText(string $text): string
    {
        $clean = $this->sanitizeAscii($text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    }

    private function sanitizeAscii(string $text): string
    {
        $replacements = [
            '—' => '-',
            '–' => '-',
            '•' => '|',
            '“' => '"',
            '”' => '"',
            '‘' => "'",
            '’' => "'",
        ];
        $text = strtr($text, $replacements);
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            return preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
        }

        return preg_replace('/[^\x20-\x7E]/', '', $converted) ?? '';
    }

    private function truncate(string $text, int $max): string
    {
        $clean = trim($text);
        if (mb_strlen($clean) <= $max) {
            return $clean;
        }
        return mb_substr($clean, 0, max(1, $max - 2)) . '..';
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Camera;
use App\Services\ReportService;
use App\Services\SimpleExcelExporter;
use App\Services\SimplePdfExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Controller Dashboard Laporan, Rekap Harian/Bulanan/Tahunan, Filter Tanggal,
 * Grafik Penyewaan, dan Ekspor PDF/Excel untuk Owner (US-2001, US-2004, US-2005, & US-3001).
 */
class OwnerController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly SimplePdfExporter $pdfExporter,
        private readonly SimpleExcelExporter $excelExporter,
    ) {}

    /**
     * Halaman utama dashboard Owner (laporan, grafik, & rekap bulanan).
     */
    public function dashboard(Request $request)
    {
        $now   = now('Asia/Jakarta');
        $bulan = max(1, min(12, (int) $request->query('bulan', $now->month)));
        $tahun = max(2020, min(2100, (int) $request->query('tahun', $now->year)));

        $anchor = Carbon::create($tahun, $bulan, 1, 0, 0, 0, 'Asia/Jakarta');

        // US-2005 & US-3001: Agregasi terpadu bebas N+1 via ReportService
        $rekapBulanan     = $this->reportService->rekapBulanan($bulan, $tahun);
        $monthlySeries    = $this->reportService->grafikBulanan($bulan, $tahun, 12);
        $kameraTerfavorit = $this->reportService->kameraTerfavorit(null, null, 5);

        $ringkasanPeriode = [
            'harian'  => $this->reportService->rekapHarian($request->query('tanggal', $now->format('Y-m-d'))),
            'bulanan' => $rekapBulanan,
            'tahunan' => $this->reportService->rekapTahunan($tahun),
        ];

        $chartMode = $request->query('chart_mode', 'tahunan');
        if (! in_array($chartMode, ['tahunan', 'rolling12'], true)) {
            $chartMode = 'tahunan';
        }
        $yearlySeries = $ringkasanPeriode['tahunan']['breakdown_bulanan'] ?? [];

        // Ringkasan status unit kamera dalam 1 query agregasi
        $cameraCounts = Camera::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalKamera     = (int) $cameraCounts->sum();
        $kameraTersedia  = (int) ($cameraCounts[Camera::STATUS_TERSEDIA] ?? 0);
        $kameraPerbaikan = (int) ($cameraCounts[Camera::STATUS_PERBAIKAN] ?? 0);
        $kameraTersewa   = (int) (($cameraCounts[Camera::STATUS_TERSEWA] ?? 0) + ($cameraCounts['disewa'] ?? 0));

        $perStatus = $rekapBulanan['per_status'] ?? [];
        $statusBreakdown = [
            'Disetujui'           => (int) ($perStatus['Disetujui'] ?? 0),
            'Selesai'             => (int) ($perStatus['Selesai'] ?? 0),
            'Menunggu Verifikasi' => (int) ($perStatus['Menunggu Verifikasi'] ?? 0),
            'Ditolak'             => (int) ($perStatus['Ditolak'] ?? 0),
        ];

        $antreanTerbaru = Booking::with(['user', 'unit'])
            ->where('status_booking', 'Menunggu Verifikasi')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $data = [
            'bulan'            => $bulan,
            'tahun'            => $tahun,
            'periodeLabel'     => $anchor->translatedFormat('F Y'),
            'rekapBulanan'     => $rekapBulanan,
            'rekapBulanIni'    => $rekapBulanan,
            'ringkasanPeriode' => $ringkasanPeriode,
            'monthlySeries'    => $monthlySeries,
            'yearlySeries'     => $yearlySeries,
            'chartMode'        => $chartMode,
            'transaksiRekap'   => $rekapBulanan['transaksi'],
            'perKamera'        => $rekapBulanan['per_kamera'],
            'perPenyewa'       => $rekapBulanan['per_penyewa'],
            'kameraTerfavorit' => $kameraTerfavorit,
            'statusBreakdown'  => $statusBreakdown,
            'totalKamera'      => $totalKamera,
            'kameraTersedia'   => $kameraTersedia,
            'kameraPerbaikan'  => $kameraPerbaikan,
            'kameraTersewa'    => $kameraTersewa,
            'menungguVerif'    => Booking::where('status_booking', 'Menunggu Verifikasi')->count(),
            'disetujuiAktif'   => (int) (($perStatus['Disetujui'] ?? 0) + ($perStatus['Aktif'] ?? 0)),
            'antreanTerbaru'   => $antreanTerbaru,
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Dashboard Admin — Laporan & Rekap Bulanan',
                'data'    => $data,
            ], 200);
        }

        return view('admin.dashboard', $data);
    }

    /**
     * US-2004 & US-2005: Endpoint JSON agregasi rekap transaksi harian, bulanan, tahunan, atau rentang tanggal.
     */
    public function rekap(Request $request)
    {
        $report = $this->resolveReportFromRequest($request);

        return response()->json([
            'message' => 'Data rekap transaksi berhasil dimuat.',
            'data'    => $report,
        ]);
    }

    /**
     * US-2004: Filter tanggal & ekspor laporan rekap transaksi ke format PDF.
     */
    public function exportPdf(Request $request)
    {
        $report = $this->resolveReportFromRequest($request);
        $userName = optional($request->user())->name ?? 'Owner';

        $pdfBinary = $this->pdfExporter->generateTransactionReport($report, $userName);
        $slugPeriode = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($report['periode'] . '-' . ($report['tanggal'] ?? $report['tanggal_mulai'] ?? ($report['bulan'] ?? '') . '-' . ($report['tahun'] ?? ''))));
        $filename = 'laporan-digicam-padang-' . trim($slugPeriode, '-') . '.pdf';

        return response($pdfBinary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length'      => strlen($pdfBinary),
            'Cache-Control'       => 'private, max-age=0, must-revalidate',
        ]);
    }

    /**
     * US-2004: Ekspor laporan rekap transaksi sekali klik ke format Excel (.csv UTF-8 BOM).
     */
    public function exportExcel(Request $request)
    {
        $report = $this->resolveReportFromRequest($request);
        $userName = optional($request->user())->name ?? 'Owner';

        $csvContent = $this->excelExporter->generateTransactionReport($report, $userName);
        $slugPeriode = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($report['periode'] . '-' . ($report['tanggal'] ?? $report['tanggal_mulai'] ?? ($report['bulan'] ?? '') . '-' . ($report['tahun'] ?? ''))));
        $filename = 'laporan-digicam-padang-' . trim($slugPeriode, '-') . '.csv';

        return response($csvContent, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length'      => strlen($csvContent),
            'Cache-Control'       => 'private, max-age=0, must-revalidate',
        ]);
    }

    /**
     * Validasi filter tanggal/periode dan bangun data laporan via ReportService.
     */
    private function resolveReportFromRequest(Request $request): array
    {
        $validated = $request->validate([
            'periode'         => ['nullable', 'in:harian,bulanan,tahunan,rentang'],
            'tanggal'         => ['nullable', 'date'],
            'bulan'           => ['nullable', 'integer', 'between:1,12'],
            'tahun'           => ['nullable', 'integer', 'between:2020,2100'],
            'tanggal_mulai'   => ['nullable', 'date', 'required_with:tanggal_selesai'],
            'tanggal_selesai' => ['nullable', 'date', 'required_with:tanggal_mulai', 'after_or_equal:tanggal_mulai'],
            'unit_id'         => ['nullable', 'integer', 'exists:cameras,id'],
            'status_booking'  => ['nullable', 'string', 'in:Menunggu Verifikasi,Disetujui,Aktif,Selesai,Ditolak,Dibatalkan,Gagal,Menunggu Pembayaran'],
        ], [
            'periode.in'                     => 'Periode tidak valid. Pilih: harian, bulanan, tahunan, atau rentang.',
            'tanggal.date'                   => 'Format tanggal tidak valid.',
            'bulan.between'                  => 'Bulan harus bernilai antara 1 sampai 12.',
            'tahun.between'                  => 'Tahun harus bernilai antara 2020 sampai 2100.',
            'tanggal_mulai.required_with'    => 'Tanggal mulai wajib diisi jika tanggal selesai diisi.',
            'tanggal_selesai.required_with'  => 'Tanggal selesai wajib diisi jika tanggal mulai diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'unit_id.exists'                 => 'Unit kamera yang dipilih tidak ditemukan.',
        ]);

        $now    = now('Asia/Jakarta');
        $unitId = isset($validated['unit_id']) ? (int) $validated['unit_id'] : null;

        // Jika tanggal_mulai & tanggal_selesai dikirim, prioritaskan mode rentang tanggal (US-2004)
        if (! empty($validated['tanggal_mulai']) && ! empty($validated['tanggal_selesai'])) {
            return $this->reportService->rekapRentangTanggal(
                tanggalMulai: $validated['tanggal_mulai'],
                tanggalSelesai: $validated['tanggal_selesai'],
                unitId: $unitId,
                statusBooking: $validated['status_booking'] ?? null,
            );
        }

        $periode = $validated['periode'] ?? 'bulanan';

        return match ($periode) {
            'harian'  => $this->reportService->rekapHarian(
                tanggal: $validated['tanggal'] ?? $now->format('Y-m-d'),
                unitId: $unitId,
            ),
            'tahunan' => $this->reportService->rekapTahunan(
                tahun: (int) ($validated['tahun'] ?? $now->year),
                unitId: $unitId,
            ),
            default   => $this->reportService->rekapBulanan(
                bulan: (int) ($validated['bulan'] ?? $now->month),
                tahun: (int) ($validated['tahun'] ?? $now->year),
                unitId: $unitId,
            ),
        };
    }
}

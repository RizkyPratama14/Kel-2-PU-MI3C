<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Camera;
use App\Services\ReportService;
use App\Services\SimplePdfExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Controller Dashboard Laporan, Rekap Harian/Bulanan/Tahunan, Filter Tanggal,
 * dan Ekspor PDF untuk Owner (US-2001, US-2004, & US-2005).
 */
class OwnerController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly SimplePdfExporter $pdfExporter,
    ) {}

    /**
     * Halaman utama dashboard Owner (laporan, grafik, & rekap bulanan).
     */
    public function dashboard(Request $request)
    {
        $now   = now('Asia/Jakarta');
        $bulan = max(1, min(12, (int) $request->query('bulan', $now->month)));
        $tahun = max(2020, min(2100, (int) $request->query('tahun', $now->year)));

        $rekapBulanan = Booking::hitungRekapBulanan($bulan, $tahun);

        // Seri grafik 6 bulan terakhir (berakhir pada bulan & tahun terpilih)
        $anchor = Carbon::create($tahun, $bulan, 1, 0, 0, 0, 'Asia/Jakarta');
        $monthlySeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $period = $anchor->copy()->subMonths($i);
            $rekap  = Booking::hitungRekapBulanan($period->month, $period->year);
            $monthlySeries[] = [
                'label'            => $period->translatedFormat('M Y'),
                'bulan'            => $period->month,
                'tahun'            => $period->year,
                'total_transaksi'  => $rekap['total_transaksi'],
                'total_pendapatan' => $rekap['total_pendapatan'],
                'total_durasi_jam' => $rekap['total_durasi_jam'],
            ];
        }

        $transaksiRekap = Booking::with(['user', 'unit'])
            ->masukRekapBulanan($bulan, $tahun)
            ->orderByDesc('mulai_at')
            ->get();

        $periodStart = $anchor->copy()->startOfMonth();
        $periodEnd   = $anchor->copy()->endOfMonth();

        $statusBreakdown = [
            'Disetujui'           => Booking::whereBetween('mulai_at', [$periodStart, $periodEnd])->where('status_booking', 'Disetujui')->count(),
            'Selesai'             => Booking::whereBetween('mulai_at', [$periodStart, $periodEnd])->where('status_booking', 'Selesai')->count(),
            'Menunggu Verifikasi' => Booking::whereBetween('mulai_at', [$periodStart, $periodEnd])->where('status_booking', 'Menunggu Verifikasi')->count(),
            'Ditolak'             => Booking::whereBetween('mulai_at', [$periodStart, $periodEnd])->where('status_booking', 'Ditolak')->count(),
        ];

        $ringkasanPeriode = $this->reportService->ringkasanSemuaPeriode(
            tanggal: $request->query('tanggal', $now->format('Y-m-d')),
            bulan: $bulan,
            tahun: $tahun,
        );

        $data = [
            'bulan'            => $bulan,
            'tahun'            => $tahun,
            'periodeLabel'     => $anchor->translatedFormat('F Y'),
            'rekapBulanan'     => $rekapBulanan,
            'ringkasanPeriode' => $ringkasanPeriode,
            'monthlySeries'    => $monthlySeries,
            'transaksiRekap'   => $transaksiRekap,
            'statusBreakdown'  => $statusBreakdown,
            'totalKamera'      => Camera::count(),
            'kameraTersedia'   => Camera::where('status', Camera::STATUS_TERSEDIA)->count(),
            'kameraPerbaikan'  => Camera::where('status', Camera::STATUS_PERBAIKAN)->count(),
            'kameraTersewa'    => Camera::whereIn('status', [Camera::STATUS_TERSEWA, 'disewa'])->count(),
            'menungguVerif'    => Booking::where('status_booking', 'Menunggu Verifikasi')->count(),
        ];

        if ($request->expectsJson() || ! view()->exists('owner.dashboard')) {
            return response()->json([
                'message' => 'Dashboard Owner — Laporan & Rekap Bulanan',
                'data'    => $data,
            ], 200);
        }

        return view('owner.dashboard', $data);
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

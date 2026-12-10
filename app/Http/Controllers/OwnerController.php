<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Camera;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Controller Dashboard Laporan & Grafik untuk Owner (US-2001 & US-2003).
 */
class OwnerController extends Controller
{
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

        $data = [
            'bulan'            => $bulan,
            'tahun'            => $tahun,
            'periodeLabel'     => $anchor->translatedFormat('F Y'),
            'rekapBulanan'     => $rekapBulanan,
            'monthlySeries'    => $monthlySeries,
            'transaksiRekap'   => $transaksiRekap,
            'statusBreakdown'  => $statusBreakdown,
            'totalKamera'      => Camera::count(),
            'kameraTersedia'   => Camera::where('status', Camera::STATUS_TERSEDIA)->count(),
            'kameraPerbaikan'  => Camera::where('status', Camera::STATUS_PERBAIKAN)->count(),
            'kameraTersewa'    => Camera::whereIn('status', [Camera::STATUS_TERSEWA, 'disewa'])->count(),
            'menungguVerif'    => Booking::where('status_booking', 'Menunggu Verifikasi')->count(),
        ];

        if (view()->exists('owner.dashboard')) {
            return view('owner.dashboard', $data);
        }

        return response()->json([
            'message' => 'Dashboard Owner — Laporan & Rekap Bulanan',
            'data'    => $data,
        ], 200);
    }
}

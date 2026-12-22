<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * US-2004 & US-2005: Service agregasi data rekap transaksi harian, bulanan, tahunan,
 * serta filter rentang tanggal untuk laporan Owner & ekspor PDF.
 */
class ReportService
{
    private const TZ = 'Asia/Jakarta';

    /**
     * Rekap transaksi harian untuk satu tanggal (format YYYY-MM-DD).
     */
    public function rekapHarian(string $tanggal, ?int $unitId = null): array
    {
        $date = Carbon::parse($tanggal, self::TZ);

        return $this->buildReport(
            start: $date->copy()->startOfDay(),
            end: $date->copy()->endOfDay(),
            periode: 'harian',
            label: $date->translatedFormat('d F Y'),
            unitId: $unitId,
            extra: ['tanggal' => $date->format('Y-m-d')]
        );
    }

    /**
     * Rekap transaksi bulanan beserta agregasi harian dalam bulan tersebut.
     */
    public function rekapBulanan(int $bulan, int $tahun, ?int $unitId = null): array
    {
        $anchor = Carbon::create($tahun, $bulan, 1, 0, 0, 0, self::TZ);
        $report = $this->buildReport(
            start: $anchor->copy()->startOfMonth(),
            end: $anchor->copy()->endOfMonth(),
            periode: 'bulanan',
            label: $anchor->translatedFormat('F Y'),
            unitId: $unitId,
            extra: ['bulan' => $bulan, 'tahun' => $tahun]
        );

        $groupedByDay = $report['transaksi']
            ->groupBy(fn (Booking $b) => Carbon::parse($b->mulai_at)->setTimezone(self::TZ)->format('Y-m-d'));

        $breakdownHarian = [];
        $daysInMonth = $anchor->daysInMonth;
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $d = Carbon::create($tahun, $bulan, $day, 0, 0, 0, self::TZ);
            $key = $d->format('Y-m-d');
            $rows = $groupedByDay->get($key, collect());

            $breakdownHarian[] = [
                'tanggal'          => $key,
                'label'            => $d->translatedFormat('d M Y'),
                'total_transaksi'  => $rows->count(),
                'total_durasi_jam' => (int) $rows->sum('durasi_jam'),
                'total_pendapatan' => (int) $rows->sum('estimasi_harga'),
            ];
        }

        $report['breakdown_harian'] = $breakdownHarian;

        return $report;
    }

    /**
     * Rekap transaksi tahunan beserta agregasi 12 bulan (Januari - Desember).
     */
    public function rekapTahunan(int $tahun, ?int $unitId = null): array
    {
        $anchor = Carbon::create($tahun, 1, 1, 0, 0, 0, self::TZ);
        $report = $this->buildReport(
            start: $anchor->copy()->startOfYear(),
            end: $anchor->copy()->endOfYear(),
            periode: 'tahunan',
            label: "Tahun {$tahun}",
            unitId: $unitId,
            extra: ['tahun' => $tahun]
        );

        $groupedByMonth = $report['transaksi']
            ->groupBy(fn (Booking $b) => (int) Carbon::parse($b->mulai_at)->setTimezone(self::TZ)->month);

        $breakdownBulanan = [];
        for ($m = 1; $m <= 12; $m++) {
            $period = Carbon::create($tahun, $m, 1, 0, 0, 0, self::TZ);
            $rows = $groupedByMonth->get($m, collect());

            $breakdownBulanan[] = [
                'bulan'            => $m,
                'tahun'            => $tahun,
                'label'            => $period->translatedFormat('F Y'),
                'short_label'      => $period->translatedFormat('M'),
                'total_transaksi'  => $rows->count(),
                'total_durasi_jam' => (int) $rows->sum('durasi_jam'),
                'total_pendapatan' => (int) $rows->sum('estimasi_harga'),
            ];
        }

        $report['breakdown_bulanan'] = $breakdownBulanan;

        return $report;
    }

    /**
     * Rekap transaksi berdasarkan filter rentang tanggal bebas (US-2004).
     */
    public function rekapRentangTanggal(
        string $tanggalMulai,
        string $tanggalSelesai,
        ?int $unitId = null,
        ?string $statusBooking = null
    ): array {
        $start = Carbon::parse($tanggalMulai, self::TZ)->startOfDay();
        $end   = Carbon::parse($tanggalSelesai, self::TZ)->endOfDay();

        $label = $start->translatedFormat('d F Y') . ' s/d ' . $end->translatedFormat('d F Y');

        $report = $this->buildReport(
            start: $start,
            end: $end,
            periode: 'rentang',
            label: $label,
            unitId: $unitId,
            statusBooking: $statusBooking,
            extra: [
                'tanggal_mulai'   => $start->format('Y-m-d'),
                'tanggal_selesai' => $end->format('Y-m-d'),
            ]
        );

        $breakdownHarian = $report['transaksi']
            ->groupBy(fn (Booking $b) => Carbon::parse($b->mulai_at)->setTimezone(self::TZ)->format('Y-m-d'))
            ->sortKeys()
            ->map(function (Collection $rows, string $dateKey) {
                $d = Carbon::parse($dateKey, self::TZ);
                return [
                    'tanggal'          => $dateKey,
                    'label'            => $d->translatedFormat('d M Y'),
                    'total_transaksi'  => $rows->count(),
                    'total_durasi_jam' => (int) $rows->sum('durasi_jam'),
                    'total_pendapatan' => (int) $rows->sum('estimasi_harga'),
                ];
            })
            ->values()
            ->all();

        $report['breakdown_harian'] = $breakdownHarian;

        return $report;
    }

    /**
     * Ringkasan gabungan harian, bulanan, dan tahunan sekaligus (US-2005).
     */
    public function ringkasanSemuaPeriode(?string $tanggal = null, ?int $bulan = null, ?int $tahun = null, ?int $unitId = null): array
    {
        $now = now(self::TZ);
        $targetTanggal = $tanggal ?: $now->format('Y-m-d');
        $targetBulan   = $bulan ?: $now->month;
        $targetTahun   = $tahun ?: $now->year;

        return [
            'harian'  => $this->rekapHarian($targetTanggal, $unitId),
            'bulanan' => $this->rekapBulanan($targetBulan, $targetTahun, $unitId),
            'tahunan' => $this->rekapTahunan($targetTahun, $unitId),
        ];
    }

    /**
     * Core query builder & aggregator yang kompatibel dengan MySQL maupun SQLite.
     */
    private function buildReport(
        Carbon $start,
        Carbon $end,
        string $periode,
        string $label,
        ?int $unitId = null,
        ?string $statusBooking = null,
        array $extra = []
    ): array {
        if (! Schema::hasTable('bookings')) {
            return array_merge([
                'periode'          => $periode,
                'label'            => $label,
                'start_at'         => $start->format('Y-m-d H:i:s'),
                'end_at'           => $end->format('Y-m-d H:i:s'),
                'total_transaksi'  => 0,
                'total_pendapatan' => 0,
                'total_durasi_jam' => 0,
                'rata_rata_nilai'  => 0,
                'per_kamera'       => [],
                'per_penyewa'      => [],
                'per_status'       => [
                    'Disetujui'           => 0,
                    'Aktif'               => 0,
                    'Selesai'             => 0,
                    'Menunggu Verifikasi' => 0,
                    'Ditolak'             => 0,
                ],
                'transaksi'        => collect(),
            ], $extra);
        }

        // Ambil seluruh booking pada rentang untuk hitung breakdown semua status
        $allQuery = Booking::query()
            ->whereBetween('mulai_at', [$start, $end]);

        if ($unitId !== null) {
            $allQuery->where('unit_id', $unitId);
        }

        $allRows = $allQuery->get(['status_booking', 'status_verifikasi']);

        $perStatus = [
            'Disetujui'           => $allRows->where('status_booking', 'Disetujui')->count(),
            'Aktif'               => $allRows->where('status_booking', 'Aktif')->count(),
            'Selesai'             => $allRows->where('status_booking', 'Selesai')->count(),
            'Menunggu Verifikasi' => $allRows->where('status_booking', 'Menunggu Verifikasi')->count(),
            'Ditolak'             => $allRows->where('status_booking', 'Ditolak')->count(),
        ];

        // Transaksi valid untuk pendapatan & rekap (atau sesuai filter status eksplisit)
        $validQuery = Booking::with(['user', 'unit'])
            ->whereBetween('mulai_at', [$start, $end])
            ->orderBy('mulai_at');

        if ($unitId !== null) {
            $validQuery->where('unit_id', $unitId);
        }

        if ($statusBooking !== null && $statusBooking !== '') {
            $validQuery->where('status_booking', $statusBooking);
        } else {
            $validQuery->masukRekapBulanan();
        }

        $rows = $validQuery->get();

        $totalTransaksi  = $rows->count();
        $totalPendapatan = (int) $rows->sum('estimasi_harga');
        $totalDurasiJam  = (int) $rows->sum('durasi_jam');

        $perKamera = $this->groupByCamera($rows);
        $perPenyewa = $this->groupByTenant($rows);

        return array_merge([
            'periode'          => $periode,
            'label'            => $label,
            'start_at'         => $start->format('Y-m-d H:i:s'),
            'end_at'           => $end->format('Y-m-d H:i:s'),
            'total_transaksi'  => $totalTransaksi,
            'total_pendapatan' => $totalPendapatan,
            'total_durasi_jam' => $totalDurasiJam,
            'rata_rata_nilai'  => $totalTransaksi > 0 ? (int) round($totalPendapatan / $totalTransaksi) : 0,
            'per_kamera'       => $perKamera,
            'per_penyewa'      => $perPenyewa,
            'per_status'       => $perStatus,
            'transaksi'        => $rows,
        ], $extra);
    }

    /**
     * US-2005: Kelompokkan rincian transaksi valid per unit kamera.
     */
    public function groupByCamera(Collection $rows): array
    {
        return $rows->groupBy('unit_id')
            ->map(function (Collection $group, $camId) {
                $first = $group->first();
                return [
                    'unit_id'          => (int) $camId,
                    'nama_kamera'      => $first?->unit?->nama ?? "Unit #{$camId}",
                    'merek'            => $first?->unit?->merek ?? '-',
                    'foto_url'         => $first?->unit?->foto_url ?? asset('images/placeholder.svg'),
                    'jumlah_sewa'      => $group->count(),
                    'total_durasi_jam' => (int) $group->sum('durasi_jam'),
                    'total_pendapatan' => (int) $group->sum('estimasi_harga'),
                ];
            })
            ->sortByDesc('total_pendapatan')
            ->sortByDesc('jumlah_sewa')
            ->values()
            ->all();
    }

    /**
     * US-2005: Kelompokkan rekap transaksi valid per penyewa (perorangan).
     */
    public function groupByTenant(Collection $rows): array
    {
        return $rows->groupBy('user_id')
            ->map(function (Collection $group, $userId) {
                $first = $group->first();
                return [
                    'user_id'          => (int) $userId,
                    'nama_penyewa'     => $first?->user?->name ?? "Penyewa #{$userId}",
                    'email'            => $first?->user?->email ?? '-',
                    'no_whatsapp'      => $first?->user?->no_whatsapp ?? '-',
                    'jumlah_sewa'      => $group->count(),
                    'total_durasi_jam' => (int) $group->sum('durasi_jam'),
                    'total_pendapatan' => (int) $group->sum('estimasi_harga'),
                    'unit_disewa'      => $group->pluck('unit.nama')->filter()->unique()->values()->all(),
                ];
            })
            ->sortByDesc('jumlah_sewa')
            ->sortByDesc('total_pendapatan')
            ->values()
            ->all();
    }

    /**
     * US-3001: Seri grafik penyewaan bulanan dalam satu query (bebas N+1).
     */
    public function grafikBulanan(int $bulan, int $tahun, int $jumlahBulan = 6): array
    {
        $anchor = Carbon::create($tahun, $bulan, 1, 0, 0, 0, self::TZ);
        $windowStart = $anchor->copy()->subMonths($jumlahBulan - 1)->startOfMonth();
        $windowEnd   = $anchor->copy()->endOfMonth();

        $grouped = collect();
        if (Schema::hasTable('bookings')) {
            $grouped = Booking::query()
                ->masukRekapBulanan()
                ->whereBetween('mulai_at', [$windowStart, $windowEnd])
                ->get(['mulai_at', 'durasi_jam', 'estimasi_harga'])
                ->groupBy(fn (Booking $b) => Carbon::parse($b->mulai_at)->setTimezone(self::TZ)->format('Y-m'));
        }

        $series = [];
        for ($i = $jumlahBulan - 1; $i >= 0; $i--) {
            $period = $anchor->copy()->subMonths($i);
            $key    = $period->format('Y-m');
            $rows   = $grouped->get($key, collect());

            $series[] = [
                'label'            => $period->translatedFormat('M Y'),
                'bulan'            => $period->month,
                'tahun'            => $period->year,
                'total_transaksi'  => $rows->count(),
                'total_pendapatan' => (int) $rows->sum('estimasi_harga'),
                'total_durasi_jam' => (int) $rows->sum('durasi_jam'),
            ];
        }

        return $series;
    }

    /**
     * US-3001: Ringkasan kamera terfavorit dari agregasi transaksi valid (bebas N+1).
     */
    public function kameraTerfavorit(?int $bulan = null, ?int $tahun = null, int $limit = 5): array
    {
        if (! Schema::hasTable('bookings')) {
            return [];
        }

        $query = Booking::query()
            ->with('unit:id,nama,merek,foto,status')
            ->masukRekapBulanan($bulan, $tahun);

        $rows = $query->get(['unit_id', 'durasi_jam', 'estimasi_harga']);

        return array_slice($this->groupByCamera($rows), 0, $limit);
    }
}

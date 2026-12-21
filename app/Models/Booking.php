<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Booking extends Model
{
    public const VERIFIKASI_STATUSES = [
        'Menunggu Verifikasi',
        'Disetujui',
        'Ditolak',
        'Selesai',
    ];

    public const ACTIVE_LOCK_STATUSES = [
        'Menunggu Verifikasi',
        'Disetujui',
        'Aktif',
        'Tersewa',
    ];

    public const REKAP_STATUSES = [
        'Disetujui',
        'Aktif',
        'Selesai',
    ];

    protected $fillable = [
        'kode_booking',
        'user_id',
        'unit_id',
        'mulai_at',
        'selesai_at',
        'durasi_jam',
        'estimasi_harga',
        'lokasi_pickup',
        'catatan',
        'metode_pembayaran',
        'status_booking',
        'status_verifikasi',
        'alasan_penolakan',
        'status_updated_at',
        'status_pembayaran',
        'payment_ref',
        'expired_at',
    ];

    protected $casts = [
        'mulai_at'          => 'datetime',
        'selesai_at'        => 'datetime',
        'expired_at'        => 'datetime',
        'status_updated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Booking $booking) {
            // Sinkronisasi status_verifikasi <-> status_booking dan catat status_updated_at saat berubah
            if ($booking->isDirty('status_verifikasi') && ! $booking->isDirty('status_booking')) {
                $booking->status_booking = $booking->status_verifikasi;
            } elseif ($booking->isDirty('status_booking') && ! $booking->isDirty('status_verifikasi')) {
                if (in_array($booking->status_booking, self::VERIFIKASI_STATUSES, true)) {
                    $booking->status_verifikasi = $booking->status_booking;
                }
            }

            if ($booking->exists && ($booking->isDirty('status_verifikasi') || $booking->isDirty('status_booking'))) {
                if (! $booking->isDirty('status_updated_at')) {
                    $booking->status_updated_at = now('Asia/Jakarta');
                }
            }
        });
    }

    // ── Relasi ──────────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Camera::class, 'unit_id');
    }

    // ── Scopes ──────────────────────────────────────────────────────────────

    /**
     * Scope: booking yang aktif mengunci slot jadwal (US-1004 & US-2003).
     * Aktif = "Menunggu Verifikasi" / "Disetujui" / "Aktif" / "Tersewa"
     *       ATAU "Menunggu Pembayaran" + expired_at > now()
     * Booking berstatus "Ditolak", "Selesai", "Dibatalkan", "Gagal" TIDAK mengunci jadwal.
     */
    public function scopeAktif($query)
    {
        return $query->where(function ($q) {
            $q->where(function ($active) {
                $active->whereIn('status_booking', self::ACTIVE_LOCK_STATUSES);

                if (Schema::hasColumn('bookings', 'status_verifikasi')) {
                    $active->where(function ($ver) {
                        $ver->whereNull('status_verifikasi')
                            ->orWhereNotIn('status_verifikasi', ['Ditolak', 'Selesai']);
                    });
                }
            })->orWhere(fn ($sub) => $sub
                ->where('status_booking', 'Menunggu Pembayaran')
                ->where('expired_at', '>', now('Asia/Jakarta'))
            );
        });
    }

    /**
     * Scope: booking yang tumpang-tindih waktu pada unit tertentu.
     */
    public function scopeBentrokDengan($query, int $unitId, $mulai, $selesai)
    {
        return $query
            ->where('unit_id', $unitId)
            ->aktif()
            ->where('mulai_at', '<', $selesai)
            ->where('selesai_at', '>', $mulai);
    }

    /**
     * Scope: booking yang masuk perhitungan rekap bulanan (Disetujui, Aktif, Selesai).
     */
    public function scopeMasukRekapBulanan($query, ?int $bulan = null, ?int $tahun = null)
    {
        $query->where(function ($q) {
            $q->whereIn('status_booking', self::REKAP_STATUSES);

            if (Schema::hasColumn('bookings', 'status_verifikasi')) {
                $q->orWhereIn('status_verifikasi', ['Disetujui', 'Selesai']);
            }
        })->whereNotIn('status_booking', ['Ditolak', 'Dibatalkan', 'Gagal']);

        if ($bulan !== null && $tahun !== null) {
            $start = Carbon::create($tahun, $bulan, 1, 0, 0, 0, 'Asia/Jakarta')->startOfMonth();
            $end   = $start->copy()->endOfMonth();
            $query->whereBetween('mulai_at', [$start, $end]);
        }

        return $query;
    }

    /**
     * Scope: booking dalam rentang tanggal tertentu berdasarkan mulai_at (US-2004 & US-2005).
     */
    public function scopeDalamRentangTanggal($query, $start, $end)
    {
        return $query->whereBetween('mulai_at', [
            Carbon::parse($start, 'Asia/Jakarta')->startOfDay(),
            Carbon::parse($end, 'Asia/Jakarta')->endOfDay(),
        ]);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Hitung ringkasan rekap bulanan dari booking yang disetujui/selesai.
     */
    public static function hitungRekapBulanan(?int $bulan = null, ?int $tahun = null): array
    {
        if (! Schema::hasTable('bookings')) {
            return [
                'total_transaksi'  => 0,
                'total_pendapatan' => 0,
                'total_durasi_jam' => 0,
                'per_kamera'       => [],
            ];
        }

        $now = now('Asia/Jakarta');
        $targetBulan = $bulan ?? $now->month;
        $targetTahun = $tahun ?? $now->year;

        $rows = static::with('unit')
            ->masukRekapBulanan($targetBulan, $targetTahun)
            ->get();

        $perKamera = $rows->groupBy('unit_id')->map(function ($group, $unitId) {
            $first = $group->first();
            return [
                'unit_id'          => (int) $unitId,
                'nama_kamera'      => $first?->unit?->nama ?? "Unit #{$unitId}",
                'jumlah_sewa'      => $group->count(),
                'total_durasi_jam' => (int) $group->sum('durasi_jam'),
                'total_pendapatan' => (int) $group->sum('estimasi_harga'),
            ];
        })->values()->all();

        return [
            'bulan'            => $targetBulan,
            'tahun'            => $targetTahun,
            'total_transaksi'  => $rows->count(),
            'total_pendapatan' => (int) $rows->sum('estimasi_harga'),
            'total_durasi_jam' => (int) $rows->sum('durasi_jam'),
            'per_kamera'       => $perKamera,
        ];
    }

    /**
     * Cek apakah slot sudah dipesan atau unit sedang tidak tersedia (US-1004 & US-2002).
     */
    public static function adaBentrok(int $unitId, $mulai, $selesai, ?int $excludeBookingId = null): bool
    {
        if (Schema::hasTable('cameras')) {
            $cameraStatus = Camera::where('id', $unitId)->value('status');
            if ($cameraStatus !== null && strtolower(trim((string) $cameraStatus)) !== 'tersedia') {
                return true;
            }
        }

        if (! Schema::hasTable('bookings')) {
            return false;
        }

        $query = static::bentrokDengan($unitId, $mulai, $selesai);
        if ($excludeBookingId !== null) {
            $query->where('id', '!=', $excludeBookingId);
        }

        return $query->exists();
    }

    /**
     * Tentukan status ketersediaan unit: "Tersedia", "Tersewa", atau "Perbaikan".
     */
    public static function cekStatus(int $unitId, string $mulai, string $selesai): string
    {
        if (Schema::hasTable('cameras')) {
            $cameraStatus = Camera::where('id', $unitId)->value('status');
            if ($cameraStatus !== null) {
                $norm = strtolower(trim((string) $cameraStatus));
                if ($norm === 'perbaikan') {
                    return Camera::STATUS_PERBAIKAN;
                }
                if (in_array($norm, ['tersewa', 'disewa'], true)) {
                    return Camera::STATUS_TERSEWA;
                }
            }
        }

        return static::adaBentrok($unitId, $mulai, $selesai)
            ? Camera::STATUS_TERSEWA
            : Camera::STATUS_TERSEDIA;
    }

    /**
     * Logic perbandingan bentrok (overlap) murni antara dua rentang waktu.
     * Jadwal berdampingan presisi (misal selesai 12:00 dan mulai 12:00) TIDAK bentrok.
     */
    public static function isOverlap(string $mulaiA, string $selesaiA, string $mulaiB, string $selesaiB): bool
    {
        $startA = Carbon::parse($mulaiA);
        $endA   = Carbon::parse($selesaiA);
        $startB = Carbon::parse($mulaiB);
        $endB   = Carbon::parse($selesaiB);

        return $startA->lt($endB) && $endA->gt($startB);
    }

    /**
     * Generate kode booking unik.
     * Format: BK-YYYYMMDD-XXXX (XXXX = 4 huruf/angka acak)
     */
    public static function generateKode(): string
    {
        if (! Schema::hasTable('bookings')) {
            return 'BK-' . now('Asia/Jakarta')->format('Ymd') . '-' . strtoupper(Str::random(4));
        }

        do {
            $kode = 'BK-' . now('Asia/Jakarta')->format('Ymd') . '-' . strtoupper(Str::random(4));
        } while (static::where('kode_booking', $kode)->exists());

        return $kode;
    }
}

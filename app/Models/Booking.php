<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
<<<<<<< HEAD
=======
use Illuminate\Support\Facades\Schema;
>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
use Illuminate\Support\Str;

class Booking extends Model
{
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
            $verifikasiStatuses = ['Menunggu Verifikasi', 'Disetujui', 'Ditolak', 'Selesai'];

            // Sinkronisasi status_verifikasi <-> status_booking dan catat status_updated_at saat berubah
            if ($booking->isDirty('status_verifikasi') && ! $booking->isDirty('status_booking')) {
                $booking->status_booking = $booking->status_verifikasi;
            } elseif ($booking->isDirty('status_booking') && ! $booking->isDirty('status_verifikasi')) {
                if (in_array($booking->status_booking, $verifikasiStatuses, true)) {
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
     * Scope: booking yang mengunci slot (US-1004 & US-2003).
     * Aktif = "Menunggu Verifikasi" / "Disetujui" / "Aktif"
     *       ATAU "Menunggu Pembayaran" + expired_at > now()
     */
    public function scopeAktif($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('status_booking', ['Menunggu Verifikasi', 'Disetujui', 'Aktif'])
                ->orWhere(fn ($sub) => $sub
                    ->where('status_booking', 'Menunggu Pembayaran')
                    ->where('expired_at', '>', now())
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

    // ── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Cek apakah slot sudah dipesan (US-1004).
     */
    public static function adaBentrok(int $unitId, $mulai, $selesai): bool
    {
<<<<<<< HEAD
        if (!\Illuminate\Support\Facades\Schema::hasTable('bookings')) {
            return false;
        }
=======
        if (!Schema::hasTable('bookings')) {
            return false;
        }

>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
        return static::bentrokDengan($unitId, $mulai, $selesai)->exists();
    }

    /**
<<<<<<< HEAD
     * Generate kode booking unik: BK-YYYYMMDD-XXXX
     */
    public static function generateKode(): string
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('bookings')) {
=======
     * Tentukan status ketersediaan unit: "Tersedia" atau "Tersewa".
     *
     * Aturan bentrok (overlap):
     * Dua rentang waktu [A, B) dan [C, D) dianggap bentrok jika:
     *   mulai_A < selesai_B && selesai_A > mulai_B
     */
    public static function cekStatus(int $unitId, string $mulai, string $selesai): string
    {
        return static::adaBentrok($unitId, $mulai, $selesai) ? 'Tersewa' : 'Tersedia';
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
        if (!Schema::hasTable('bookings')) {
>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
            return 'BK-' . now('Asia/Jakarta')->format('Ymd') . '-' . strtoupper(Str::random(4));
        }

        do {
            $kode = 'BK-' . now('Asia/Jakarta')->format('Ymd') . '-' . strtoupper(Str::random(4));
        } while (static::where('kode_booking', $kode)->exists());

        return $kode;
    }
}
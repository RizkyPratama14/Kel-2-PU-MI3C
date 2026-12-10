<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Camera;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Service untuk perbandingan status ketersediaan unit (kamera) (US-1004 & US-2002).
 */
class BookingAvailabilityService
{
    public const STATUS_TERSEDIA  = Camera::STATUS_TERSEDIA;
    public const STATUS_TERSEWA   = Camera::STATUS_TERSEWA;
    public const STATUS_PERBAIKAN = Camera::STATUS_PERBAIKAN;

    /**
     * Tentukan status unit pada rentang waktu tertentu ('Tersedia', 'Tersewa', atau 'Perbaikan').
     */
    public function cekStatus(int $unitId, string $mulai, string $selesai): string
    {
        if (Schema::hasTable('cameras')) {
            $camera = Camera::find($unitId);
            if ($camera) {
                if ($camera->isPerbaikan()) {
                    return self::STATUS_PERBAIKAN;
                }
                if ($camera->isTersewa()) {
                    return self::STATUS_TERSEWA;
                }
            }
        }

        return $this->adaOverlap($unitId, $mulai, $selesai)
            ? self::STATUS_TERSEWA
            : self::STATUS_TERSEDIA;
    }

    /**
     * Cek apakah ada overlap jadwal atau unit sedang Perbaikan / Tersewa.
     */
    public function adaOverlap(int $unitId, string $mulai, string $selesai): bool
    {
        return Booking::adaBentrok($unitId, $mulai, $selesai);
    }

    /**
     * Cek apakah dua rentang waktu mentah overlap (tanpa query DB).
     */
    public static function isOverlap(string $mulaiA, string $selesaiA, string $mulaiB, string $selesaiB): bool
    {
        $startA = Carbon::parse($mulaiA);
        $endA   = Carbon::parse($selesaiA);
        $startB = Carbon::parse($mulaiB);
        $endB   = Carbon::parse($selesaiB);

        return $startA->lt($endB) && $endA->gt($startB);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Camera extends Model
{
    public const STATUS_TERSEDIA  = 'Tersedia';
    public const STATUS_PERBAIKAN = 'Perbaikan';
    public const STATUS_TERSEWA   = 'Tersewa';

    public const VALID_STATUSES = [
        self::STATUS_TERSEDIA,
        self::STATUS_PERBAIKAN,
        self::STATUS_TERSEWA,
    ];

    protected $fillable = [
        'nama',
        'merek',
        'harga_per_hari',
        'deskripsi',
        'foto',
        'status',
    ];

    /**
     * Relasi ke seluruh transaksi/booking untuk unit kamera ini.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'unit_id');
    }

    /**
     * Relasi ke transaksi/booking yang sedang aktif mengunci jadwal unit ini.
     */
    public function activeBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'unit_id')->aktif();
    }

    /**
     * Relasi ke ulasan penyewa untuk unit kamera ini (US-1007).
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Cek apakah kamera sedang memiliki transaksi aktif atau status Tersewa.
     */
    public function hasActiveBookings(): bool
    {
        return $this->activeBookings()->exists();
    }

    /**
     * Normalisasi label status agar konsisten (Tersedia, Perbaikan, Tersewa).
     */
    public static function normalizeStatus(?string $status): ?string
    {
        if ($status === null) {
            return null;
        }

        return match (strtolower(trim($status))) {
            'tersedia'          => self::STATUS_TERSEDIA,
            'perbaikan'         => self::STATUS_PERBAIKAN,
            'tersewa', 'disewa' => self::STATUS_TERSEWA,
            default             => null,
        };
    }

    public function isTersedia(): bool
    {
        return strtolower(trim((string) $this->status)) === 'tersedia';
    }

    public function isPerbaikan(): bool
    {
        return strtolower(trim((string) $this->status)) === 'perbaikan';
    }

    public function isTersewa(): bool
    {
        return in_array(strtolower(trim((string) $this->status)), ['tersewa', 'disewa'], true);
    }

    public function isAvailableForBooking(): bool
    {
        return $this->isTersedia();
    }

    /**
     * Scope unit yang berstatus Tersedia (tidak sedang Perbaikan maupun Tersewa).
     */
    public function scopeAvailableForBooking($query)
    {
        return $query->whereIn('status', [self::STATUS_TERSEDIA, 'tersedia']);
    }

    /**
     * URL foto kamera (mendukung upload di storage/app/public/cameras dan aset bawaan public/images).
     */
    public function getFotoUrlAttribute(): string
    {
        if (empty($this->foto)) {
            return asset('images/placeholder.svg');
        }

        if (Str::startsWith($this->foto, ['http://', 'https://'])) {
            return $this->foto;
        }

        $normalized = ltrim($this->foto, '/');

        if (Str::startsWith($normalized, 'cameras/') || Storage::disk('public')->exists($normalized)) {
            return asset('storage/' . $normalized);
        }

        if (file_exists(public_path('images/' . $normalized))) {
            return asset('images/' . $normalized);
        }

        return asset('images/placeholder.svg');
    }
}

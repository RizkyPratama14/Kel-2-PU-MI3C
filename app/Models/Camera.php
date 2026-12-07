<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Camera extends Model
{
    public const STATUS_TERSEDIA = 'Tersedia';
    public const STATUS_PERBAIKAN = 'Perbaikan';
    public const STATUS_TERSEWA = 'Tersewa';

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
     * Cek apakah kamera sedang memiliki transaksi aktif.
     */
    public function hasActiveBookings(): bool
    {
        return $this->activeBookings()->exists();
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

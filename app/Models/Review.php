<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * US-1007: Model untuk ulasan, kritik, dan saran dari penyewa.
 */
class Review extends Model
{
    public const KATEGORI_ULASAN = 'ulasan';
    public const KATEGORI_KRITIK = 'kritik';
    public const KATEGORI_SARAN  = 'saran';

    public const VALID_KATEGORIS = [
        self::KATEGORI_ULASAN,
        self::KATEGORI_KRITIK,
        self::KATEGORI_SARAN,
    ];

    public const STATUS_BARU          = 'baru';
    public const STATUS_TAMPIL        = 'tampil';
    public const STATUS_DISEMBUNYIKAN = 'disembunyikan';

    public const VALID_STATUSES = [
        self::STATUS_BARU,
        self::STATUS_TAMPIL,
        self::STATUS_DISEMBUNYIKAN,
    ];

    protected $fillable = [
        'user_id',
        'camera_id',
        'booking_id',
        'kategori',
        'rating',
        'judul',
        'isi_pesan',
        'status',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    // ── Relasi ──────────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function camera(): BelongsTo
    {
        return $this->belongsTo(Camera::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    // ── Scopes ──────────────────────────────────────────────────────────────

    public function scopeTampil($query)
    {
        return $query->where('status', self::STATUS_TAMPIL);
    }

    public function scopeKategori($query, string $kategori)
    {
        return $query->where('kategori', strtolower(trim($kategori)));
    }
}

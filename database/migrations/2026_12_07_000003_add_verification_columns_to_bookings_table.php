<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Task 12 (US-2003): Penyesuaian Kolom Tabel Transaksi (bookings).
 * Menambahkan status verifikasi ('Menunggu Verifikasi', 'Disetujui', 'Ditolak', 'Selesai'),
 * alasan_penolakan (nullable text), dan status_updated_at (timestamp).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bookings')) {
            return;
        }

        // Perluas enum status_booking agar mencakup 'Disetujui' dan 'Ditolak' selain status existing Sprint 2
        if (Schema::hasColumn('bookings', 'status_booking')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->enum('status_booking', [
                    'Menunggu Verifikasi',
                    'Disetujui',
                    'Ditolak',
                    'Selesai',
                    'Menunggu Pembayaran',
                    'Aktif',
                    'Dibatalkan',
                    'Gagal',
                ])->default('Menunggu Verifikasi')->change();
            });
        }

        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'status_verifikasi')) {
                $table->enum('status_verifikasi', [
                    'Menunggu Verifikasi',
                    'Disetujui',
                    'Ditolak',
                    'Selesai',
                ])->default('Menunggu Verifikasi')->after('status_booking');
            }

            if (! Schema::hasColumn('bookings', 'alasan_penolakan')) {
                $table->text('alasan_penolakan')->nullable()->after('status_verifikasi');
            }

            if (! Schema::hasColumn('bookings', 'status_updated_at')) {
                $table->timestamp('status_updated_at')->nullable()->after('alasan_penolakan');
            }
        });

        // Sinkronisasi awal nilai status_verifikasi untuk baris yang sudah ada
        if (Schema::hasColumn('bookings', 'status_booking') && Schema::hasColumn('bookings', 'status_verifikasi')) {
            DB::table('bookings')
                ->where('status_booking', 'Selesai')
                ->update(['status_verifikasi' => 'Selesai']);
            DB::table('bookings')
                ->where('status_booking', 'Disetujui')
                ->update(['status_verifikasi' => 'Disetujui']);
            DB::table('bookings')
                ->where('status_booking', 'Ditolak')
                ->update(['status_verifikasi' => 'Ditolak']);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('bookings')) {
            return;
        }

        Schema::table('bookings', function (Blueprint $table) {
            $cols = [];
            foreach (['status_verifikasi', 'alasan_penolakan', 'status_updated_at'] as $col) {
                if (Schema::hasColumn('bookings', $col)) {
                    $cols[] = $col;
                }
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

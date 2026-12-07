<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Task 6 (US-2002): Penyesuaian Skema Tabel Unit Kamera (cameras)
 * & Relasi Foreign Key ke Tabel Transaksi (bookings).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Pastikan kolom `foto` dan `status` pada tabel `cameras` sesuai US-2002
        Schema::table('cameras', function (Blueprint $table) {
            if (! Schema::hasColumn('cameras', 'foto')) {
                $table->string('foto')->nullable()->after('deskripsi');
            }
        });

        if (! Schema::hasColumn('cameras', 'status')) {
            Schema::table('cameras', function (Blueprint $table) {
                $table->enum('status', ['Tersedia', 'Perbaikan', 'Tersewa'])
                    ->default('Tersedia')
                    ->after('foto');
            });
        } else {
            // Ubah sementara ke string agar pemetaan nilai lama ('tersedia', 'disewa') aman di MySQL & SQLite
            Schema::table('cameras', function (Blueprint $table) {
                $table->string('status', 30)->default('Tersedia')->change();
            });

            DB::table('cameras')
                ->whereIn('status', ['tersedia', 'Tersedia'])
                ->update(['status' => 'Tersedia']);

            DB::table('cameras')
                ->whereIn('status', ['disewa', 'tersewa', 'Tersewa'])
                ->update(['status' => 'Tersewa']);

            DB::table('cameras')
                ->whereIn('status', ['perbaikan', 'Perbaikan'])
                ->update(['status' => 'Perbaikan']);

            DB::table('cameras')
                ->whereNull('status')
                ->orWhereNotIn('status', ['Tersedia', 'Perbaikan', 'Tersewa'])
                ->update(['status' => 'Tersedia']);

            Schema::table('cameras', function (Blueprint $table) {
                $table->enum('status', ['Tersedia', 'Perbaikan', 'Tersewa'])
                    ->default('Tersedia')
                    ->change();
            });
        }

        // 2. Pastikan relasi foreign key bookings.unit_id -> cameras.id terpasang rapi
        if (Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'unit_id')) {
            $foreignKeys = Schema::getForeignKeys('bookings');
            $hasUnitFk = collect($foreignKeys)->contains(function ($fk) {
                return in_array('unit_id', $fk['columns'] ?? [], true);
            });

            if (! $hasUnitFk) {
                Schema::table('bookings', function (Blueprint $table) {
                    $table->foreign('unit_id', 'bookings_unit_id_foreign')
                        ->references('id')
                        ->on('cameras')
                        ->cascadeOnUpdate()
                        ->restrictOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bookings')) {
            $foreignKeys = Schema::getForeignKeys('bookings');
            $hasUnitFk = collect($foreignKeys)->contains(function ($fk) {
                return ($fk['name'] ?? '') === 'bookings_unit_id_foreign'
                    || in_array('unit_id', $fk['columns'] ?? [], true);
            });

            if ($hasUnitFk) {
                Schema::table('bookings', function (Blueprint $table) {
                    $table->dropForeign('bookings_unit_id_foreign');
                });
            }
        }

        if (Schema::hasColumn('cameras', 'status')) {
            Schema::table('cameras', function (Blueprint $table) {
                $table->string('status', 30)->default('Tersedia')->change();
            });
        }
    }
};

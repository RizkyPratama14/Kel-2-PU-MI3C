<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Task 1 (US-2001): Penyesuaian Tabel Pengguna (users).
 * Memastikan kolom `role` bertipe enum ('admin', 'owner', 'penyewa') dengan default 'penyewa'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'no_whatsapp')) {
                $table->string('no_whatsapp', 20)->nullable()->after('email');
            }
        });

        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['admin', 'owner', 'penyewa'])
                    ->default('penyewa')
                    ->after('no_whatsapp');
            });
        } else {
            // Normalisasi nilai lama (misalnya 'user' atau null) sebelum ubah ke enum
            DB::table('users')
                ->whereNull('role')
                ->orWhereNotIn('role', ['admin', 'owner', 'penyewa'])
                ->update(['role' => 'penyewa']);

            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['admin', 'owner', 'penyewa'])
                    ->default('penyewa')
                    ->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('penyewa')->change();
            });
        }
    }
};

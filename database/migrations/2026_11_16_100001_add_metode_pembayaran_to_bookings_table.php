<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Task T9/T15: Tambahkan kolom 'metode_pembayaran' pada tabel bookings.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('bookings') && ! Schema::hasColumn('bookings', 'metode_pembayaran')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('metode_pembayaran')->nullable()->after('status_pembayaran');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('metode_pembayaran');
        });
    }
};

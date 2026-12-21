<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-1007: Struktur database untuk fitur ulasan, kritik, dan saran dari penyewa.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $table) {
                $table->id();

                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();

                $table->foreignId('camera_id')
                    ->nullable()
                    ->constrained('cameras')
                    ->nullOnDelete();

                $table->foreignId('booking_id')
                    ->nullable()
                    ->constrained('bookings')
                    ->nullOnDelete();

                $table->enum('kategori', ['ulasan', 'kritik', 'saran'])
                    ->default('saran');

                $table->unsignedTinyInteger('rating')->nullable(); // 1..5 (wajib untuk kategori 'ulasan')
                $table->string('judul', 120)->nullable();
                $table->text('isi_pesan');

                $table->enum('status', ['baru', 'tampil', 'disembunyikan'])
                    ->default('tampil');

                $table->timestamps();

                $table->index('user_id', 'reviews_user_id_index');
                $table->index('camera_id', 'reviews_camera_id_index');
                $table->index(['kategori', 'status'], 'reviews_kategori_status_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};

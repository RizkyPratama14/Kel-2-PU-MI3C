<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Camera;
use App\Models\Review;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\CameraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Sprint4ReviewsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CameraSeeder::class);
    }

    // ── US-1007: Struktur Database & Validasi Ulasan / Kritik / Saran ───────

    public function test_reviews_table_schema_and_relationships(): void
    {
        $this->assertTrue(Schema::hasTable('reviews'));
        $this->assertTrue(Schema::hasColumns('reviews', [
            'id',
            'user_id',
            'camera_id',
            'booking_id',
            'kategori',
            'rating',
            'judul',
            'isi_pesan',
            'status',
            'created_at',
            'updated_at',
        ]));

        $user = User::factory()->create(['role' => 'penyewa']);
        $camera = Camera::first();
        $booking = Booking::create([
            'kode_booking'      => 'BK-REV-001',
            'user_id'           => $user->id,
            'unit_id'           => $camera->id,
            'mulai_at'          => now('Asia/Jakarta')->subDays(2),
            'selesai_at'        => now('Asia/Jakarta')->subDay(),
            'durasi_jam'        => 24,
            'estimasi_harga'    => 100000,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Selesai',
            'status_verifikasi' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        $review = Review::create([
            'user_id'    => $user->id,
            'camera_id'  => $camera->id,
            'booking_id' => $booking->id,
            'kategori'   => Review::KATEGORI_ULASAN,
            'rating'     => 5,
            'judul'      => 'Kamera Sangat Bersih',
            'isi_pesan'  => 'Pelayanan cepat dan hasil foto Canon EOS M10 sangat memuaskan.',
            'status'     => Review::STATUS_TAMPIL,
        ]);

        $this->assertEquals($user->id, $review->user->id);
        $this->assertEquals($camera->id, $review->camera->id);
        $this->assertEquals($booking->id, $review->booking->id);
        $this->assertCount(1, $user->reviews);
        $this->assertCount(1, $camera->reviews);
    }

    public function test_us_1007_guest_cannot_submit_review_or_feedback(): void
    {
        $response = $this->postJson(route('ulasan.store'), [
            'kategori'  => 'saran',
            'isi_pesan' => 'Tambahkan pilihan lensa untuk kamera mirrorless.',
        ]);

        $response->assertStatus(401);
        $this->assertDatabaseCount('reviews', 0);

        $webResponse = $this->post(route('ulasan.store'), [
            'kategori'  => 'saran',
            'isi_pesan' => 'Tambahkan pilihan lensa untuk kamera mirrorless.',
        ]);
        $webResponse->assertRedirect(route('login'));
    }

    public function test_us_1007_validation_for_review_and_feedback_submission(): void
    {
        $penyewa = User::factory()->create(['role' => 'penyewa']);
        $otherUser = User::factory()->create(['role' => 'penyewa']);
        $camera = Camera::first();

        $otherBooking = Booking::create([
            'kode_booking'      => 'BK-OTHER-01',
            'user_id'           => $otherUser->id,
            'unit_id'           => $camera->id,
            'mulai_at'          => now('Asia/Jakarta')->subDays(3),
            'selesai_at'        => now('Asia/Jakarta')->subDays(2),
            'durasi_jam'        => 24,
            'estimasi_harga'    => 100000,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Selesai',
            'status_verifikasi' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        // Gagal: kategori invalid & isi_pesan terlalu pendek
        $this->actingAs($penyewa)->postJson(route('ulasan.store'), [
            'kategori'  => 'komplain',
            'isi_pesan' => 'pendek',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['kategori', 'isi_pesan']);

        // Gagal: kategori ulasan wajib rating 1..5
        $this->actingAs($penyewa)->postJson(route('ulasan.store'), [
            'kategori'  => 'ulasan',
            'camera_id' => $camera->id,
            'isi_pesan' => 'Kualitas kamera bagus sekali untuk liburan.',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['rating']);

        // Gagal: rating di luar rentang 1..5
        $this->actingAs($penyewa)->postJson(route('ulasan.store'), [
            'kategori'  => 'ulasan',
            'rating'    => 6,
            'isi_pesan' => 'Kualitas kamera bagus sekali untuk liburan.',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['rating']);

        // Gagal: menautkan booking milik penyewa lain
        $this->actingAs($penyewa)->postJson(route('ulasan.store'), [
            'kategori'   => 'kritik',
            'booking_id' => $otherBooking->id,
            'isi_pesan'  => 'Pengambilan agak telat kemarin sore.',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['booking_id']);

        // Berhasil: kirim saran (tanpa rating)
        $this->actingAs($penyewa)->postJson(route('ulasan.store'), [
            'kategori'  => 'saran',
            'judul'     => 'Tambah Tripod',
            'isi_pesan' => 'Sebaiknya tersedia add-on tripod lipat agar lebih praktis.',
        ])->assertStatus(201);

        // Berhasil: kirim ulasan kamera (dengan rating 5)
        $this->actingAs($penyewa)->postJson(route('ulasan.store'), [
            'kategori'  => 'ulasan',
            'camera_id' => $camera->id,
            'rating'    => 5,
            'judul'     => 'Mantap',
            'isi_pesan' => 'Unit mulus, baterai awet, dan hasil foto sangat tajam.',
        ])->assertStatus(201);

        $this->assertDatabaseCount('reviews', 2);

        // Publik bisa melihat ulasan dan rata-rata rating
        $this->getJson(route('ulasan.index'))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('rata_rating', 5);
    }

    public function test_us_1007_tenant_review_page_renders_empty_state_testimonials_and_feedback_form(): void
    {
        // 1. Empty state & guest form prompt
        $emptyResp = $this->get(route('ulasan.index'));
        $emptyResp->assertStatus(200);
        $emptyResp->assertSee('Belum Ada Testimoni');
        $emptyResp->assertSee('Kirim Ulasan, Kritik & Saran', false);

        // 2. Setelah ada ulasan tampil & penyewa login, daftar testimoni & form tampil
        $penyewa = User::factory()->create(['role' => 'penyewa', 'name' => 'Ririn Penyewa']);
        $camera = Camera::first();

        Review::create([
            'user_id'   => $penyewa->id,
            'camera_id' => $camera->id,
            'kategori'  => Review::KATEGORI_ULASAN,
            'rating'    => 5,
            'judul'     => 'Hasil Foto Aesthetic',
            'isi_pesan' => 'Kamera sangat bersih dan pelayanan ramah.',
            'status'    => Review::STATUS_TAMPIL,
        ]);

        $authResp = $this->actingAs($penyewa)->get(route('ulasan.index'));
        $authResp->assertStatus(200);
        $authResp->assertSee('Ririn Penyewa');
        $authResp->assertSee($camera->nama);
        $authResp->assertSee('Hasil Foto Aesthetic');
        $authResp->assertSee('Kamera sangat bersih dan pelayanan ramah.');
        $authResp->assertSee('Kirim Masukan Sekarang');

        // 3. Submit kritik & saran via form web
        $postResp = $this->actingAs($penyewa)->post(route('ulasan.store'), [
            'kategori'  => 'saran',
            'judul'     => 'Tambah Baterai Cadangan',
            'isi_pesan' => 'Semoga ke depannya tersedia baterai cadangan tambahan.',
        ]);
        $postResp->assertRedirect();
        $postResp->assertSessionHas('success');
        $this->assertDatabaseHas('reviews', [
            'user_id'  => $penyewa->id,
            'kategori' => 'saran',
            'judul'    => 'Tambah Baterai Cadangan',
        ]);
    }

    // ── US-2005: Agregasi Harian, Bulanan, dan Tahunan ──────────────────────

    public function test_us_2005_daily_monthly_and_yearly_aggregation_queries(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $penyewa = User::factory()->create(['role' => 'penyewa']);
        $cam1 = Camera::find(1) ?? Camera::first();
        $cam2 = Camera::where('id', '!=', $cam1->id)->first();

        // 2 transaksi valid di tanggal 2026-12-10
        Booking::create([
            'kode_booking'      => 'BK-AGG-1',
            'user_id'           => $penyewa->id,
            'unit_id'           => $cam1->id,
            'mulai_at'          => '2026-12-10 09:00:00',
            'selesai_at'        => '2026-12-10 15:00:00',
            'durasi_jam'        => 6,
            'estimasi_harga'    => 50000,
            'lokasi_pickup'     => 'PNP',
            'status_booking'    => 'Disetujui',
            'status_verifikasi' => 'Disetujui',
            'status_pembayaran' => 'Lunas',
        ]);

        Booking::create([
            'kode_booking'      => 'BK-AGG-2',
            'user_id'           => $penyewa->id,
            'unit_id'           => $cam2->id,
            'mulai_at'          => '2026-12-10 10:00:00',
            'selesai_at'        => '2026-12-11 10:00:00',
            'durasi_jam'        => 24,
            'estimasi_harga'    => 80000,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Selesai',
            'status_verifikasi' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        // 1 transaksi valid di bulan lain (November 2026)
        Booking::create([
            'kode_booking'      => 'BK-AGG-3',
            'user_id'           => $penyewa->id,
            'unit_id'           => $cam1->id,
            'mulai_at'          => '2026-11-15 08:00:00',
            'selesai_at'        => '2026-11-16 08:00:00',
            'durasi_jam'        => 24,
            'estimasi_harga'    => 100000,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Selesai',
            'status_verifikasi' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        // 1 transaksi Ditolak di 2026-12-10 (TIDAK boleh masuk pendapatan!)
        Booking::create([
            'kode_booking'      => 'BK-AGG-REJECT',
            'user_id'           => $penyewa->id,
            'unit_id'           => $cam1->id,
            'mulai_at'          => '2026-12-10 16:00:00',
            'selesai_at'        => '2026-12-10 20:00:00',
            'durasi_jam'        => 4,
            'estimasi_harga'    => 45000,
            'lokasi_pickup'     => 'PNP',
            'status_booking'    => 'Ditolak',
            'status_verifikasi' => 'Ditolak',
            'alasan_penolakan'  => 'Bukti transfer tidak sesuai.',
            'status_pembayaran' => 'Gagal',
        ]);

        $service = new ReportService();

        // Harian: 2 transaksi valid, 130.000, 30 jam
        $harian = $service->rekapHarian('2026-12-10');
        $this->assertEquals(2, $harian['total_transaksi']);
        $this->assertEquals(130000, $harian['total_pendapatan']);
        $this->assertEquals(30, $harian['total_durasi_jam']);
        $this->assertEquals(1, $harian['per_status']['Ditolak']);

        // Bulanan: Desember 2026 = 2 transaksi, 130.000, 31 baris breakdown harian
        $bulanan = $service->rekapBulanan(12, 2026);
        $this->assertEquals(2, $bulanan['total_transaksi']);
        $this->assertEquals(130000, $bulanan['total_pendapatan']);
        $this->assertCount(31, $bulanan['breakdown_harian']);

        // Tahunan: 2026 = 3 transaksi valid, 230.000, 12 baris breakdown bulanan
        $tahunan = $service->rekapTahunan(2026);
        $this->assertEquals(3, $tahunan['total_transaksi']);
        $this->assertEquals(230000, $tahunan['total_pendapatan']);
        $this->assertEquals(54, $tahunan['total_durasi_jam']);
        $this->assertCount(12, $tahunan['breakdown_bulanan']);

        // Cek endpoint JSON Owner
        $this->actingAs($owner)
            ->getJson(route('owner.laporan.rekap', ['periode' => 'tahunan', 'tahun' => 2026]))
            ->assertOk()
            ->assertJsonPath('data.total_transaksi', 3)
            ->assertJsonPath('data.total_pendapatan', 230000);
    }

    // ── US-2004: Filter Tanggal & Ekspor Laporan PDF ────────────────────────

    public function test_us_2004_date_filter_and_pdf_export(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'name' => 'Owner Test']);
        $penyewa = User::factory()->create(['role' => 'penyewa', 'name' => 'Alivia Penyewa']);
        $camera = Camera::first();

        Booking::create([
            'kode_booking'      => 'BK-PDF-001',
            'user_id'           => $penyewa->id,
            'unit_id'           => $camera->id,
            'mulai_at'          => '2026-12-05 09:00:00',
            'selesai_at'        => '2026-12-06 09:00:00',
            'durasi_jam'        => 24,
            'estimasi_harga'    => 100000,
            'lokasi_pickup'     => 'Padang',
            'metode_pembayaran' => 'bank_transfer',
            'status_booking'    => 'Selesai',
            'status_verifikasi' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        // Validasi: tanggal_selesai < tanggal_mulai harus ditolak
        $this->actingAs($owner)
            ->getJson(route('owner.laporan.export-pdf', [
                'tanggal_mulai'   => '2026-12-20',
                'tanggal_selesai' => '2026-12-05',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal_selesai']);

        // Ekspor PDF valid dengan filter rentang tanggal
        $response = $this->actingAs($owner)->get(route('owner.laporan.export-pdf', [
            'tanggal_mulai'   => '2026-12-01',
            'tanggal_selesai' => '2026-12-15',
        ]));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));

        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringContainsString('%%EOF', $content);
        $this->assertStringContainsString('BK-PDF-001', $content);
    }
}

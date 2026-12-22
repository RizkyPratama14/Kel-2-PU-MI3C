<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Camera;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\CameraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CameraSeeder::class);
    }

    public function test_unified_admin_dashboard_renders_kpis_12_month_chart_thumbnails_and_no_second_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Digicam']);
        $penyewa = User::factory()->create(['role' => 'penyewa', 'name' => 'Sari Penyewa']);
        $camera = Camera::first();

        Booking::create([
            'kode_booking'      => 'BK-ADM-UI-1',
            'user_id'           => $penyewa->id,
            'unit_id'           => $camera->id,
            'mulai_at'          => '2026-12-05 09:00:00',
            'selesai_at'        => '2026-12-06 09:00:00',
            'durasi_jam'        => 24,
            'estimasi_harga'    => $camera->harga_per_hari,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Selesai',
            'status_verifikasi' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        // Mode default (Januari - Desember tahun terpilih) di /admin
        $response = $this->actingAs($admin)->get(route('admin.dashboard', [
            'bulan'      => 12,
            'tahun'      => 2026,
            'chart_mode' => 'tahunan',
        ]));

        $response->assertOk();
        $response->assertSee('Dashboard Admin');
        $response->assertDontSee('Dashboard Owner');
        $response->assertSee('Total Transaksi &amp; Pendapatan', false);
        $response->assertSee('Grafik Penyewaan Bulanan');
        $response->assertSee('Bar Chart');
        $response->assertSee('Line Chart');
        $response->assertSee('Ringkasan Kamera Terfavorit');
        $response->assertSee('#1 ' . $camera->nama);
        $response->assertSee($camera->foto_url, false);
        $response->assertSee('adminChartTooltip', false);
        $response->assertSee(route('admin.ulasan.index'), false);

        // Mode 12 bulan terakhir
        $rollingResponse = $this->actingAs($admin)->get(route('admin.dashboard', [
            'bulan'      => 12,
            'tahun'      => 2026,
            'chart_mode' => 'rolling12',
        ]));

        $rollingResponse->assertOk();
        $rollingResponse->assertSee('Tren jumlah penyewaan 12 bulan terakhir');
    }

    public function test_admin_reviews_page_requires_admin_or_owner_and_shows_empty_state(): void
    {
        $penyewa = User::factory()->create(['role' => 'penyewa']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('admin.ulasan.index'))->assertRedirect(route('admin.login'));
        $this->actingAs($penyewa)->get(route('admin.ulasan.index'))->assertRedirect(route('admin.login'));

        $response = $this->actingAs($admin)->get(route('admin.ulasan.index'));
        $response->assertOk();
        $response->assertSee('Daftar Kritik & Saran Penyewa');
        $response->assertSee('Belum Ada Kritik & Saran Masuk');
        $response->assertDontSee('Dashboard Owner');
    }

    public function test_admin_reviews_page_supports_search_category_sort_and_anonim_fallback(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pengirim1 = User::factory()->create(['role' => 'penyewa', 'name' => 'Andi Pratama']);
        $pengirimAnon = User::factory()->create(['role' => 'penyewa', 'name' => '']);
        $camera = Camera::first();

        $kritikLama = Review::create([
            'user_id'    => $pengirim1->id,
            'camera_id'  => $camera->id,
            'kategori'   => Review::KATEGORI_KRITIK,
            'judul'      => 'Jadwal Pickup Lama',
            'isi_pesan'  => str_repeat('Pelayanan pengambilan kamera agak menunggu saat akhir pekan. ', 4),
            'status'     => Review::STATUS_TAMPIL,
        ]);
        $kritikLama->forceFill(['created_at' => now('Asia/Jakarta')->subDays(5)])->saveQuietly();

        $saranBaru = Review::create([
            'user_id'    => $pengirimAnon->id,
            'kategori'   => Review::KATEGORI_SARAN,
            'judul'      => 'Saran Aksesoris Baru',
            'isi_pesan'  => 'Tambahkan pilihan baterai cadangan dan tas kamera tahan air.',
            'status'     => Review::STATUS_TAMPIL,
        ]);
        $saranBaru->forceFill(['created_at' => now('Asia/Jakarta')->subHour()])->saveQuietly();

        // Ulasan kamera (tidak muncul saat filter default kritik_saran, muncul saat kategori=semua)
        Review::create([
            'user_id'    => $pengirim1->id,
            'camera_id'  => $camera->id,
            'kategori'   => Review::KATEGORI_ULASAN,
            'rating'     => 5,
            'judul'      => 'Ulasan Bintang Lima',
            'isi_pesan'  => 'Kamera mulus dan hasil foto sangat tajam sekali.',
            'status'     => Review::STATUS_TAMPIL,
        ]);

        // Default: kritik & saran saja, terbaru dulu
        $defaultResp = $this->actingAs($admin)->get(route('admin.ulasan.index'));
        $defaultResp->assertOk();
        $defaultResp->assertSee('Andi Pratama');
        $defaultResp->assertSee('Anonim');
        $defaultResp->assertSee('Jadwal Pickup Lama');
        $defaultResp->assertSee('Saran Aksesoris Baru');
        $defaultResp->assertSee('Baca Selengkapnya');
        $defaultResp->assertDontSee('Ulasan Bintang Lima');
        $defaultResp->assertSeeInOrder(['Saran Aksesoris Baru', 'Jadwal Pickup Lama']);

        // Urutkan terlama lebih dulu
        $oldestResp = $this->actingAs($admin)->get(route('admin.ulasan.index', [
            'urutan' => 'terlama',
        ]));
        $oldestResp->assertOk();
        $oldestResp->assertSeeInOrder(['Jadwal Pickup Lama', 'Saran Aksesoris Baru']);

        // Filter pencarian
        $searchResp = $this->actingAs($admin)->get(route('admin.ulasan.index', [
            'q' => 'baterai cadangan',
        ]));
        $searchResp->assertOk();
        $searchResp->assertSee('Saran Aksesoris Baru');
        $searchResp->assertDontSee('Jadwal Pickup Lama');

        // Filter kategori semua
        $allResp = $this->actingAs($admin)->get(route('admin.ulasan.index', [
            'kategori' => 'semua',
        ]));
        $allResp->assertOk();
        $allResp->assertSee('Ulasan Bintang Lima');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Camera;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\CameraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OwnerReportAndExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CameraSeeder::class);
    }

    public function test_us_2005_groups_recap_by_tenant_and_camera_detail(): void
    {
        $penyewaA = User::factory()->create(['role' => 'penyewa', 'name' => 'Rizky Penyewa', 'no_whatsapp' => '0811111111']);
        $penyewaB = User::factory()->create(['role' => 'penyewa', 'name' => 'Sari Penyewa', 'no_whatsapp' => '0822222222']);

        $cam1 = Camera::find(1) ?? Camera::first();
        $cam2 = Camera::where('id', '!=', $cam1->id)->first();

        // Penyewa A menyewa cam1 2x
        Booking::create([
            'kode_booking'      => 'BK-OWN-1',
            'user_id'           => $penyewaA->id,
            'unit_id'           => $cam1->id,
            'mulai_at'          => '2026-12-05 09:00:00',
            'selesai_at'        => '2026-12-05 15:00:00',
            'durasi_jam'        => 6,
            'estimasi_harga'    => 50000,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Selesai',
            'status_verifikasi' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        Booking::create([
            'kode_booking'      => 'BK-OWN-2',
            'user_id'           => $penyewaA->id,
            'unit_id'           => $cam1->id,
            'mulai_at'          => '2026-12-10 09:00:00',
            'selesai_at'        => '2026-12-11 09:00:00',
            'durasi_jam'        => 24,
            'estimasi_harga'    => 100000,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Disetujui',
            'status_verifikasi' => 'Disetujui',
            'status_pembayaran' => 'Lunas',
        ]);

        // Penyewa B menyewa cam2 1x
        Booking::create([
            'kode_booking'      => 'BK-OWN-3',
            'user_id'           => $penyewaB->id,
            'unit_id'           => $cam2->id,
            'mulai_at'          => '2026-12-12 10:00:00',
            'selesai_at'        => '2026-12-12 22:00:00',
            'durasi_jam'        => 12,
            'estimasi_harga'    => 50000,
            'lokasi_pickup'     => 'PNP',
            'status_booking'    => 'Selesai',
            'status_verifikasi' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        // Transaksi Ditolak tidak boleh masuk rekap
        Booking::create([
            'kode_booking'      => 'BK-OWN-REJECT',
            'user_id'           => $penyewaB->id,
            'unit_id'           => $cam2->id,
            'mulai_at'          => '2026-12-14 10:00:00',
            'selesai_at'        => '2026-12-14 16:00:00',
            'durasi_jam'        => 6,
            'estimasi_harga'    => 25000,
            'lokasi_pickup'     => 'PNP',
            'status_booking'    => 'Ditolak',
            'status_verifikasi' => 'Ditolak',
            'status_pembayaran' => 'Gagal',
        ]);

        $report = (new ReportService())->rekapBulanan(12, 2026);

        // Per penyewa (2 penyewa)
        $this->assertCount(2, $report['per_penyewa']);
        $this->assertEquals('Rizky Penyewa', $report['per_penyewa'][0]['nama_penyewa']);
        $this->assertEquals(2, $report['per_penyewa'][0]['jumlah_sewa']);
        $this->assertEquals(30, $report['per_penyewa'][0]['total_durasi_jam']);
        $this->assertEquals(150000, $report['per_penyewa'][0]['total_pendapatan']);

        $this->assertEquals('Sari Penyewa', $report['per_penyewa'][1]['nama_penyewa']);
        $this->assertEquals(1, $report['per_penyewa'][1]['jumlah_sewa']);
        $this->assertEquals(50000, $report['per_penyewa'][1]['total_pendapatan']);

        // Per kamera (2 kamera)
        $this->assertCount(2, $report['per_kamera']);
        $this->assertEquals($cam1->nama, $report['per_kamera'][0]['nama_kamera']);
        $this->assertEquals(2, $report['per_kamera'][0]['jumlah_sewa']);
        $this->assertEquals(150000, $report['per_kamera'][0]['total_pendapatan']);
    }

    public function test_us_2004_one_click_excel_export_returns_utf8_bom_csv_with_recap_sections(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'name' => 'Owner Utama']);
        $penyewa = User::factory()->create(['role' => 'penyewa', 'name' => 'Alivia Penyewa']);
        $camera = Camera::first();

        Booking::create([
            'kode_booking'      => 'BK-XLS-001',
            'user_id'           => $penyewa->id,
            'unit_id'           => $camera->id,
            'mulai_at'          => '2026-12-08 09:00:00',
            'selesai_at'        => '2026-12-09 09:00:00',
            'durasi_jam'        => 24,
            'estimasi_harga'    => 100000,
            'lokasi_pickup'     => 'Padang',
            'metode_pembayaran' => 'bank_transfer',
            'status_booking'    => 'Selesai',
            'status_verifikasi' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        $response = $this->actingAs($owner)->get(route('owner.laporan.export-excel', [
            'periode' => 'bulanan',
            'bulan'   => 12,
            'tahun'   => 2026,
        ]));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.csv', (string) $response->headers->get('Content-Disposition'));

        $body = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('REKAP PER PENYEWA (PERORANGAN)', $body);
        $this->assertStringContainsString('RINCIAN PER UNIT KAMERA', $body);
        $this->assertStringContainsString('Alivia Penyewa', $body);
        $this->assertStringContainsString($camera->nama, $body);
        $this->assertStringContainsString('BK-XLS-001', $body);
    }

    public function test_us_3001_owner_dashboard_renders_monthly_chart_favorite_cameras_and_avoids_n_plus_1(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'name' => 'Owner Digicam']);
        $penyewa = User::factory()->create(['role' => 'penyewa', 'name' => 'Budi Penyewa']);
        $cameras = Camera::all();

        foreach ($cameras as $idx => $cam) {
            for ($k = 0; $k <= $idx; $k++) {
                Booking::create([
                    'kode_booking'      => 'BK-FAV-' . $idx . '-' . $k,
                    'user_id'           => $penyewa->id,
                    'unit_id'           => $cam->id,
                    'mulai_at'          => '2026-12-0' . ($idx + 1) . ' 09:00:00',
                    'selesai_at'        => '2026-12-0' . ($idx + 2) . ' 09:00:00',
                    'durasi_jam'        => 24,
                    'estimasi_harga'    => $cam->harga_per_hari,
                    'lokasi_pickup'     => 'Padang',
                    'status_booking'    => 'Selesai',
                    'status_verifikasi' => 'Selesai',
                    'status_pembayaran' => 'Lunas',
                ]);
            }
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->actingAs($owner)->get(route('owner.dashboard', [
            'bulan' => 12,
            'tahun' => 2026,
        ]));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertStatus(200);
        $response->assertSee('Grafik Penyewaan Bulanan');
        $response->assertSee('Ringkasan Kamera Terfavorit');
        $response->assertSee('Rekap per Penyewa (Perorangan)');
        $response->assertSee('Ekspor Excel (.csv)');
        $response->assertSee('Budi Penyewa');

        // Kamera terakhir punya jumlah sewa terbanyak (3x) sehingga menjadi terfavorit #1
        $topCam = $cameras->last();
        $response->assertSee('#1 ' . $topCam->nama);

        // Pastikan jumlah query tetap konstan (bebas N+1) meski transaksi bertambah
        $queryCountBefore = count($queries);
        Booking::create([
            'kode_booking'      => 'BK-FAV-EXTRA',
            'user_id'           => $penyewa->id,
            'unit_id'           => $cameras->first()->id,
            'mulai_at'          => '2026-12-18 09:00:00',
            'selesai_at'        => '2026-12-19 09:00:00',
            'durasi_jam'        => 24,
            'estimasi_harga'    => $cameras->first()->harga_per_hari,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Selesai',
            'status_verifikasi' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($owner)->get(route('owner.dashboard', [
            'bulan' => 12,
            'tahun' => 2026,
        ]))->assertStatus(200);
        $queryCountAfter = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertEquals($queryCountBefore, $queryCountAfter);
    }
}

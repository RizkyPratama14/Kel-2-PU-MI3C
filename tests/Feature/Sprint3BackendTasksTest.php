<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Camera;
use App\Models\User;
use App\Services\BookingAvailabilityService;
use Database\Seeders\CameraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Sprint3BackendTasksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CameraSeeder::class);
    }

    // ── Task 3: Login Admin & Owner ─────────────────────────────────────────

    public function test_task3_owner_can_login_and_redirects_to_owner_dashboard(): void
    {
        $owner = User::factory()->create([
            'email'    => 'owner@digicampadang.com',
            'password' => Hash::make('owner123'),
            'role'     => 'owner',
        ]);

        $response = $this->post('/admin/login', [
            'email'    => 'owner@digicampadang.com',
            'password' => 'owner123',
        ]);

        $response->assertRedirect(route('owner.dashboard'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_task3_admin_can_login_and_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email'    => 'admin@digicampadang.com',
            'password' => Hash::make('admin123'),
            'role'     => 'admin',
        ]);

        $response = $this->post('/admin/login', [
            'email'    => 'admin@digicampadang.com',
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_task3_penyewa_is_rejected_and_logged_out_on_panel_login(): void
    {
        User::factory()->create([
            'email'    => 'penyewa@digicampadang.com',
            'password' => Hash::make('rahasia123'),
            'role'     => 'penyewa',
        ]);

        $response = $this->post('/admin/login', [
            'email'    => 'penyewa@digicampadang.com',
            'password' => 'rahasia123',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    // ── Task 4: Middleware Pembatasan Akses & Anti Loop Redirect ────────────

    public function test_task4_role_isolation_between_admin_owner_penyewa_and_guest(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'owner']);
        $penyewa = User::factory()->create(['role' => 'penyewa']);

        // Guest ke /admin dan /owner -> arahkan ke halaman login panel tanpa loop
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/cameras')->assertRedirect(route('admin.login'));
        $this->get('/admin/transactions')->assertRedirect(route('admin.login'));
        $this->get('/owner')->assertRedirect(route('admin.login'));

        // Penyewa mengakses /admin atau /owner -> ditolak & diarahkan ke panel login
        $this->actingAs($penyewa)->get('/admin')->assertRedirect(route('admin.login'));
        $this->actingAs($penyewa)->get('/owner')->assertRedirect(route('admin.login'));
        // Penyewa membuka /admin/login tidak terjebak loop ke /
        $this->actingAs($penyewa)->get('/admin/login')->assertStatus(200);

        // Admin tidak boleh mengakses /owner
        $this->actingAs($admin)->get('/owner')->assertRedirect(route('admin.login'));
        $this->actingAs($admin)->get('/admin')->assertStatus(200);

        // Owner tidak boleh mengakses /admin
        $this->actingAs($owner)->get('/admin')->assertRedirect(route('admin.login'));
        $this->actingAs($owner)->get('/admin/cameras')->assertRedirect(route('admin.login'));
        $this->actingAs($owner)->get('/owner')->assertStatus(200);
    }

    // ── Task 10: Ubah Status Unit & Proteksi Hapus Unit ─────────────────────

    public function test_task10_update_status_syncs_with_availability_and_blocks_booking(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $penyewa = User::factory()->create(['role' => 'penyewa']);
        $camera = Camera::first();
        $service = new BookingAvailabilityService();

        $mulai = now('Asia/Jakarta')->addDays(2)->format('Y-m-d 10:00:00');
        $selesai = now('Asia/Jakarta')->addDays(2)->format('Y-m-d 14:00:00');

        // Awalnya Tersedia
        $this->assertEquals('Tersedia', $service->cekStatus($camera->id, $mulai, $selesai));
        $this->assertFalse(Booking::adaBentrok($camera->id, $mulai, $selesai));

        // Ubah status menjadi Perbaikan (mendukung lowercase dari partial UI)
        $this->actingAs($admin)
            ->patch(route('admin.cameras.update-status', $camera), ['status' => 'perbaikan'])
            ->assertRedirect();

        $this->assertEquals('Perbaikan', $camera->fresh()->status);
        $this->assertEquals('Perbaikan', $service->cekStatus($camera->id, $mulai, $selesai));
        $this->assertTrue(Booking::adaBentrok($camera->id, $mulai, $selesai));

        // Cek ketersediaan tidak boleh menerima jadwal unit Perbaikan
        $this->actingAs($penyewa)->post('/cek-ketersediaan', [
            'camera_id'       => $camera->id,
            'tanggal_mulai'   => now('Asia/Jakarta')->addDays(2)->format('Y-m-d'),
            'jam_mulai'       => '10:00',
            'tanggal_kembali' => now('Asia/Jakarta')->addDays(2)->format('Y-m-d'),
            'jam_kembali'     => '14:00',
        ])->assertSessionHasErrors(['camera_id']);

        // Ubah status menjadi Tersewa
        $this->actingAs($admin)
            ->patch(route('admin.cameras.update-status', $camera), ['status' => 'Tersewa'])
            ->assertRedirect();

        $this->assertEquals('Tersewa', $camera->fresh()->status);
        $this->assertEquals('Tersewa', $service->cekStatus($camera->id, $mulai, $selesai));
        $this->assertTrue(Booking::adaBentrok($camera->id, $mulai, $selesai));

        // Kembalikan menjadi Tersedia
        $this->actingAs($admin)
            ->patch(route('admin.cameras.update-status', $camera), ['status' => 'Tersedia'])
            ->assertRedirect();

        $this->assertEquals('Tersedia', $service->cekStatus($camera->id, $mulai, $selesai));
        $this->assertFalse(Booking::adaBentrok($camera->id, $mulai, $selesai));
    }

    public function test_task10_destroy_unit_is_protected_when_active_or_tersewa(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $penyewa = User::factory()->create(['role' => 'penyewa']);
        $camera = Camera::create([
            'nama'           => 'Sony ZV-1',
            'merek'          => 'Sony',
            'harga_per_hari' => 150000,
            'status'         => 'Tersedia',
        ]);

        // Status unit Tersewa -> tidak boleh dihapus
        $camera->update(['status' => 'Tersewa']);
        $this->actingAs($admin)
            ->delete(route('admin.cameras.destroy', $camera))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('cameras', ['id' => $camera->id]);

        // Kembalikan ke Tersedia, buat booking Menunggu Verifikasi -> tidak boleh dihapus
        $camera->update(['status' => 'Tersedia']);
        $booking = Booking::create([
            'kode_booking'      => 'BK-DEL-TEST',
            'user_id'           => $penyewa->id,
            'unit_id'           => $camera->id,
            'mulai_at'          => now('Asia/Jakarta')->addDays(3),
            'selesai_at'        => now('Asia/Jakarta')->addDays(4),
            'durasi_jam'        => 24,
            'estimasi_harga'    => 150000,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Menunggu Verifikasi',
            'status_verifikasi' => 'Menunggu Verifikasi',
            'status_pembayaran' => 'Belum Bayar',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.cameras.destroy', $camera))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('cameras', ['id' => $camera->id]);

        // Status Disetujui -> tetap tidak boleh dihapus
        $booking->update(['status_verifikasi' => 'Disetujui']);
        $this->actingAs($admin)
            ->delete(route('admin.cameras.destroy', $camera))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('cameras', ['id' => $camera->id]);

        // Unit baru tanpa transaksi apapun -> berhasil dihapus
        $cleanCamera = Camera::create([
            'nama'           => 'Canon G7X',
            'merek'          => 'Canon',
            'harga_per_hari' => 180000,
            'status'         => 'Tersedia',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.cameras.destroy', $cleanCamera))
            ->assertRedirect(route('admin.cameras.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('cameras', ['id' => $cleanCamera->id]);
    }

    // ── Task 15: Verifikasi Transaksi, Timestamp Server & Sinkronisasi Jadwal ─

    public function test_task15_verify_transaction_updates_timestamp_schedule_and_monthly_recap(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $penyewa = User::factory()->create(['role' => 'penyewa']);
        $camera = Camera::first();

        $mulai = now('Asia/Jakarta')->addDays(4)->setTime(10, 0);
        $selesai = now('Asia/Jakarta')->addDays(4)->setTime(14, 0);

        $booking = Booking::create([
            'kode_booking'      => 'BK-VERIFY-01',
            'user_id'           => $penyewa->id,
            'unit_id'           => $camera->id,
            'mulai_at'          => $mulai,
            'selesai_at'        => $selesai,
            'durasi_jam'        => 4,
            'estimasi_harga'    => 50000,
            'lokasi_pickup'     => 'Kampus PNP',
            'status_booking'    => 'Menunggu Verifikasi',
            'status_verifikasi' => 'Menunggu Verifikasi',
            'status_pembayaran' => 'Belum Bayar',
        ]);

        // Ditolak tanpa alasan harus gagal validasi
        $this->actingAs($admin)
            ->patch(route('admin.transactions.verify', $booking), [
                'status_verifikasi' => 'Ditolak',
                'alasan_penolakan'  => '   ',
            ])
            ->assertSessionHasErrors(['alasan_penolakan']);

        // Setujui transaksi -> mengunci jadwal, mencatat status_updated_at, & masuk rekap bulanan
        $this->actingAs($admin)
            ->patch(route('admin.transactions.verify', $booking), [
                'status_verifikasi' => 'Disetujui',
            ])
            ->assertRedirect(route('admin.transactions.index'));

        $fresh = $booking->fresh();
        $this->assertEquals('Disetujui', $fresh->status_verifikasi);
        $this->assertEquals('Disetujui', $fresh->status_booking);
        $this->assertNotNull($fresh->status_updated_at);
        $this->assertTrue(Booking::adaBentrok($camera->id, $mulai, $selesai));

        $rekapDisetujui = Booking::hitungRekapBulanan($mulai->month, $mulai->year);
        $this->assertEquals(1, $rekapDisetujui['total_transaksi']);
        $this->assertEquals(50000, $rekapDisetujui['total_pendapatan']);

        // Tolak transaksi dengan alasan -> membebaskan slot jadwal & keluar dari rekap
        $this->actingAs($admin)
            ->patch(route('admin.transactions.verify', $booking), [
                'status_verifikasi' => 'Ditolak',
                'alasan_penolakan'  => 'Bukti transfer tidak valid.',
            ])
            ->assertRedirect(route('admin.transactions.index'));

        $rejected = $booking->fresh();
        $this->assertEquals('Ditolak', $rejected->status_verifikasi);
        $this->assertEquals('Ditolak', $rejected->status_booking);
        $this->assertEquals('Bukti transfer tidak valid.', $rejected->alasan_penolakan);
        $this->assertNotNull($rejected->status_updated_at);
        $this->assertFalse(Booking::adaBentrok($camera->id, $mulai, $selesai));

        $rekapSetelahDitolak = Booking::hitungRekapBulanan($mulai->month, $mulai->year);
        $this->assertEquals(0, $rekapSetelahDitolak['total_transaksi']);
        $this->assertEquals(0, $rekapSetelahDitolak['total_pendapatan']);
    }
}

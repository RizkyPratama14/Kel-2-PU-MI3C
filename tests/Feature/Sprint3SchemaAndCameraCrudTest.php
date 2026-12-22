<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Camera;
use App\Models\User;
use Database\Seeders\CameraSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Sprint3SchemaAndCameraCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_task1_users_table_has_role_default_penyewa_and_seeder_creates_admin_and_owner(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'role'));

        $defaultUser = User::create([
            'name'     => 'Penyewa Baru',
            'email'    => 'penyewa@example.com',
            'password' => Hash::make('secret123'),
        ]);
        $this->assertEquals('penyewa', $defaultUser->fresh()->role);

        $this->seed(UserSeeder::class);

        $admin = User::where('email', 'admin@digicampadang.com')->first();
        $owner = User::where('email', 'owner@digicampadang.com')->first();

        $this->assertNotNull($admin);
        $this->assertEquals('admin', $admin->role);
        $this->assertTrue(Hash::check('admin123', $admin->password));

        $this->assertNotNull($owner);
        $this->assertEquals('owner', $owner->role);
        $this->assertTrue(Hash::check('owner123', $owner->password));
    }

    public function test_task6_cameras_schema_statuses_and_booking_foreign_key_relationship(): void
    {
        $this->assertTrue(Schema::hasColumns('cameras', ['foto', 'status']));

        $camera = Camera::create([
            'nama'           => 'Sony A7 III',
            'merek'          => 'Sony',
            'harga_per_hari' => 250000,
        ]);
        $this->assertEquals('Tersedia', $camera->fresh()->status);

        foreach (['Tersedia', 'Perbaikan', 'Tersewa'] as $status) {
            $camera->update(['status' => $status]);
            $this->assertEquals($status, $camera->fresh()->status);
        }

        $user = User::factory()->create();
        $booking = Booking::create([
            'kode_booking'      => 'BK-TEST-0001',
            'user_id'           => $user->id,
            'unit_id'           => $camera->id,
            'mulai_at'          => now('Asia/Jakarta')->addDay(),
            'selesai_at'        => now('Asia/Jakarta')->addDays(2),
            'durasi_jam'        => 24,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Menunggu Verifikasi',
            'status_pembayaran' => 'Belum Bayar',
        ]);

        $this->assertTrue($camera->hasActiveBookings());
        $this->assertCount(1, $camera->bookings);
        $this->assertEquals($camera->id, $booking->unit->id);

        // Foreign key harus menolak unit_id yang tidak ada di tabel cameras
        $this->expectException(QueryException::class);
        Booking::create([
            'kode_booking'      => 'BK-TEST-INVALID',
            'user_id'           => $user->id,
            'unit_id'           => 999999,
            'mulai_at'          => now('Asia/Jakarta')->addDay(),
            'selesai_at'        => now('Asia/Jakarta')->addDays(2),
            'durasi_jam'        => 24,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Menunggu Verifikasi',
            'status_pembayaran' => 'Belum Bayar',
        ]);
    }

    public function test_task12_bookings_table_has_verification_columns_and_tracks_status_updates(): void
    {
        $this->assertTrue(Schema::hasColumns('bookings', [
            'status_booking',
            'status_verifikasi',
            'alasan_penolakan',
            'status_updated_at',
        ]));

        $this->seed(CameraSeeder::class);
        $camera = Camera::first();
        $user = User::factory()->create();

        $booking = Booking::create([
            'kode_booking'      => 'BK-VERIF-001',
            'user_id'           => $user->id,
            'unit_id'           => $camera->id,
            'mulai_at'          => now('Asia/Jakarta')->addDay(),
            'selesai_at'        => now('Asia/Jakarta')->addDays(2),
            'durasi_jam'        => 24,
            'lokasi_pickup'     => 'Padang',
            'status_booking'    => 'Menunggu Verifikasi',
            'status_pembayaran' => 'Belum Bayar',
        ]);

        $this->assertEquals('Menunggu Verifikasi', $booking->status_verifikasi);
        $this->assertNull($booking->alasan_penolakan);

        $booking->update([
            'status_verifikasi' => 'Ditolak',
            'alasan_penolakan'  => 'Foto KTP belum jelas.',
        ]);

        $fresh = $booking->fresh();
        $this->assertEquals('Ditolak', $fresh->status_verifikasi);
        $this->assertEquals('Ditolak', $fresh->status_booking);
        $this->assertEquals('Foto KTP belum jelas.', $fresh->alasan_penolakan);
        $this->assertNotNull($fresh->status_updated_at);
    }

    public function test_task9_admin_can_store_and_update_camera_with_photo_and_sync_to_catalog(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $file = UploadedFile::fake()->image('fujifilm.webp', 800, 600);

        $storeResponse = $this->actingAs($admin)->post(route('admin.cameras.store'), [
            'nama'           => 'Fujifilm X-A3',
            'merek'          => 'Fujifilm',
            'harga_per_hari' => 110000,
            'deskripsi'      => 'Mirrorless stylish untuk traveling.',
            'status'         => 'Tersedia',
            'foto'           => $file,
        ]);

        $storeResponse->assertRedirect(route('admin.cameras.index'));

        $camera = Camera::where('nama', 'Fujifilm X-A3')->first();
        $this->assertNotNull($camera);
        $this->assertStringStartsWith('cameras/', $camera->foto);
        Storage::disk('public')->assertExists($camera->foto);

        // Langsung terbaca di halaman katalog penyewa (US-1001)
        $catalogResponse = $this->get(route('katalog'));
        $catalogResponse->assertStatus(200);
        $catalogResponse->assertSee('Fujifilm X-A3');
        $catalogResponse->assertSee('storage/' . $camera->foto);

        // Update unit kamera & ganti foto
        $oldPhoto = $camera->foto;
        $newFile = UploadedFile::fake()->image('fujifilm-new.jpg', 800, 600);

        $updateResponse = $this->actingAs($admin)->put(route('admin.cameras.update', $camera), [
            'nama'           => 'Fujifilm X-A3 Silver',
            'merek'          => 'Fujifilm',
            'harga_per_hari' => 125000,
            'deskripsi'      => 'Mirrorless edisi silver.',
            'status'         => 'Perbaikan',
            'foto'           => $newFile,
        ]);

        $updateResponse->assertRedirect(route('admin.cameras.index'));

        $updated = $camera->fresh();
        $this->assertEquals('Fujifilm X-A3 Silver', $updated->nama);
        $this->assertEquals('Perbaikan', $updated->status);
        $this->assertNotEquals($oldPhoto, $updated->foto);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($updated->foto);

        // Perubahan langsung terbaca di katalog penyewa
        $updatedCatalog = $this->get(route('katalog'));
        $updatedCatalog->assertSee('Fujifilm X-A3 Silver');
        $updatedCatalog->assertSee('Perbaikan');
    }

    public function test_task9_validates_photo_format_and_size(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $invalidFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $response = $this->actingAs($admin)->post(route('admin.cameras.store'), [
            'nama'           => 'Kamera Test',
            'merek'          => 'Canon',
            'harga_per_hari' => 90000,
            'foto'           => $invalidFile,
        ]);
        $response->assertSessionHasErrors(['foto']);

        $oversizedFile = UploadedFile::fake()->image('besar.jpg')->size(3072);
        $responseBig = $this->actingAs($admin)->post(route('admin.cameras.store'), [
            'nama'           => 'Kamera Test 2',
            'merek'          => 'Canon',
            'harga_per_hari' => 90000,
            'foto'           => $oversizedFile,
        ]);
        $responseBig->assertSessionHasErrors(['foto']);
    }

    public function test_uploaded_camera_image_route_serves_image_when_symlink_absent(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $file = UploadedFile::fake()->image('canon-test.jpg', 400, 300);

        $this->actingAs($admin)->post(route('admin.cameras.store'), [
            'nama'           => 'Canon Test Route',
            'merek'          => 'Canon',
            'harga_per_hari' => 95000,
            'foto'           => $file,
        ])->assertRedirect(route('admin.cameras.index'));

        $camera = Camera::where('nama', 'Canon Test Route')->first();
        $this->assertNotNull($camera);

        $imageResponse = $this->get('/storage/' . $camera->foto);
        $imageResponse->assertStatus(200);
    }
}

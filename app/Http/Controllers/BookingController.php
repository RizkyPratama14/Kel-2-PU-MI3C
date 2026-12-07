<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
<<<<<<< HEAD
use Illuminate\Support\Str;

class BookingController extends Controller
{
=======
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BookingController extends Controller
{
    private const STATUS_MENUNGGU_VERIFIKASI = 'Menunggu Verifikasi';

>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
    // -----------------------------------------------------------------------
    // 3 Kamera resmi Digicam Padang (hardcode, sinkron dg CameraController)
    // -----------------------------------------------------------------------
    private static function daftarKamera(): array
    {
        return [
<<<<<<< HEAD
            1 => (object)['id' => 1, 'nama' => 'Canon EOS M10',       'merek' => 'Canon'],
            2 => (object)['id' => 2, 'nama' => 'Sony Cyber-shot W320', 'merek' => 'Sony'],
            3 => (object)['id' => 3, 'nama' => 'Kodak Pixpro FZ55',    'merek' => 'Kodak'],
=======
            1 => (object) ['id' => 1, 'nama' => 'Canon EOS M10',        'merek' => 'Canon'],
            2 => (object) ['id' => 2, 'nama' => 'Sony Cyber-shot W320',  'merek' => 'Sony'],
            3 => (object) ['id' => 3, 'nama' => 'Kodak Pixpro FZ55',     'merek' => 'Kodak'],
>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
        ];
    }

    // -----------------------------------------------------------------------
<<<<<<< HEAD
    // GET /booking/form  — Tampilkan form booking (US-1005)
=======
    // GET /booking/form — Tampilkan form booking (US-1005)
>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
    // Menerima data rencana dari session (diisi oleh CameraController)
    // -----------------------------------------------------------------------
    public function form(Request $request)
    {
        $rencana = session('rencana_sewa');

        if (!$rencana) {
            return redirect()->route('cek')
                ->with('error', 'Silakan isi jadwal sewa terlebih dahulu.');
        }

<<<<<<< HEAD
        // Konversi kamera ke object dengan property yang dibutuhkan view
<<<<<<< HEAD
        $camId = (int) (is_array($rencana['camera'] ?? null) 
            ? ($rencana['camera']['id'] ?? 1) 
            : ($rencana['camera']->id ?? 1));
        $daftar  = self::daftarKamera();
        $camObj  = $daftar[$camId] ?? $daftar[1];

        // Hitung mulai_at & selesai_at dalam format datetime
        $mulaiAt   = Carbon::parse(
=======
=======
        // Konversi kamera ke object dari database (sinkron US-2002), fallback ke daftar default jika belum ada
>>>>>>> 4d7af06e810bc4d7cea40f8e5c391460aa260a43
        $camId = (int) (is_array($rencana['camera'] ?? null)
            ? ($rencana['camera']['id'] ?? 1)
            : ($rencana['camera']->id ?? 1));
        $camModel = \App\Models\Camera::find($camId);
        $daftar = self::daftarKamera();
        $camObj = $camModel
            ? (object) ['id' => $camModel->id, 'nama' => $camModel->nama, 'merek' => $camModel->merek]
            : ($daftar[$camId] ?? $daftar[1]);

        // Hitung mulai_at & selesai_at dalam format datetime
        $mulaiAt = Carbon::parse(
>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
            ($rencana['tanggal_mulai'] ?? date('Y-m-d')) . ' ' . ($rencana['jam_mulai'] ?? '08:00'),
            'Asia/Jakarta'
        );
        $selesaiAt = Carbon::parse(
            ($rencana['tanggal_kembali'] ?? date('Y-m-d', strtotime('+1 day'))) . ' ' . ($rencana['jam_kembali'] ?? '08:00'),
            'Asia/Jakarta'
        );

        // US-1004: cek ketersediaan real-time khusus unit_id kamera ini
        $tersedia = !Booking::adaBentrok($camId, $mulaiAt, $selesaiAt);

        $rencanaLengkap = array_merge($rencana, [
<<<<<<< HEAD
            'camera'    => $camObj,
            'mulai_at'  => $mulaiAt->format('Y-m-d H:i:s'),
            'selesai_at'=> $selesaiAt->format('Y-m-d H:i:s'),
=======
            'camera'     => $camObj,
            'mulai_at'   => $mulaiAt->format('Y-m-d H:i:s'),
            'selesai_at' => $selesaiAt->format('Y-m-d H:i:s'),
>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
        ]);

        return view('booking.form', [
            'rencana'  => $rencanaLengkap,
            'tersedia' => $tersedia,
        ]);
    }

    // -----------------------------------------------------------------------
<<<<<<< HEAD
    // POST /booking  — Simpan booking (US-1005)
=======
    // POST /booking — Simpan booking (US-1005)
>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
    // -----------------------------------------------------------------------
    public function store(Request $request)
    {
        $request->validate([
<<<<<<< HEAD
<<<<<<< HEAD
            'camera_id'          => ['required', 'in:1,2,3'],
            'mulai_at'           => ['required', 'date'],
            'selesai_at'         => ['required', 'date', 'after:mulai_at'],
            'durasi_jam'         => ['required', 'integer', 'min:1'],
            'estimasi_harga'     => ['required', 'integer', 'min:0'],
            'no_whatsapp'        => ['required', 'string', 'max:20'],
            'lokasi_pickup'      => ['required', 'string', 'max:255'],
            'catatan'            => ['nullable', 'string', 'max:500'],
            'metode_pembayaran'  => ['required', 'in:bank_transfer,dana,ovo,gopay'],
            'setuju_aturan'      => ['accepted'],
=======
            'camera_id'         => ['required', 'in:1,2,3'],
=======
            'camera_id'         => ['required', 'exists:cameras,id'],
>>>>>>> 4d7af06e810bc4d7cea40f8e5c391460aa260a43
            'mulai_at'          => ['required', 'date'],
            'selesai_at'        => ['required', 'date', 'after:mulai_at'],
            'durasi_jam'        => ['required', 'integer', 'min:1'],
            'estimasi_harga'    => ['required', 'integer', 'min:0'],
            'no_whatsapp'       => ['required', 'string', 'max:20'],
            'lokasi_pickup'     => ['required', 'string', 'max:255'],
            'catatan'           => ['nullable', 'string', 'max:500'],
            'metode_pembayaran' => ['required', 'in:bank_transfer,dana,ovo,gopay'],
            'setuju_aturan'     => ['accepted'],
>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
        ], [
            'camera_id.required'         => 'Kamera belum dipilih.',
            'camera_id.exists'           => 'Kamera tidak valid.',
            'mulai_at.required'          => 'Tanggal mulai wajib diisi.',
            'selesai_at.required'        => 'Tanggal selesai wajib diisi.',
            'selesai_at.after'           => 'Tanggal selesai harus setelah tanggal mulai.',
            'durasi_jam.required'        => 'Durasi jam wajib diisi.',
            'no_whatsapp.required'       => 'Nomor WhatsApp wajib diisi untuk konfirmasi.',
            'lokasi_pickup.required'     => 'Lokasi pengambilan wajib diisi.',
            'metode_pembayaran.required' => 'Silakan pilih metode pembayaran.',
            'metode_pembayaran.in'       => 'Metode pembayaran tidak valid.',
            'setuju_aturan.accepted'     => 'Anda harus menyetujui aturan sewa.',
        ]);

        $camId     = (int) $request->camera_id;
<<<<<<< HEAD
        $mulaiAt   = Carbon::parse($request->mulai_at,   'Asia/Jakarta');
        $selesaiAt = Carbon::parse($request->selesai_at, 'Asia/Jakarta');

        // Pastikan tabel bookings sudah ada di MySQL
        if (!\Illuminate\Support\Facades\Schema::hasTable('bookings')) {
            return back()->withInput()->with('error',
                '⚠️ Tabel database "bookings" belum dibuat. Harap jalankan perintah "php artisan migrate" di terminal terlebih dahulu.'
            );
        }

        // ── US-1004: Cek bentrok jadwal real-time khusus unit ini ───────
        if (Booking::adaBentrok($camId, $mulaiAt, $selesaiAt)) {
            $cam = self::daftarKamera()[$camId] ?? null;
            $namaCam = $cam ? $cam->nama : 'kamera ini';
            return back()->withInput()->with('error',
                "🔴 Maaf, unit {$namaCam} sudah dipesan untuk jadwal ini oleh penyewa lain. Anda masih bisa memilih unit kamera lain untuk waktu tersebut."
            );
        }

        // ── US-1005: Simpan booking ─────────────────────────────────────
        $booking = DB::transaction(function () use ($request, $camId, $mulaiAt, $selesaiAt) {
            // Update nomor WA user dari sesi (US-1008 AC5)
            $user = Auth::user();
            if ($request->no_whatsapp !== $user->no_whatsapp) {
                $user->no_whatsapp = $request->no_whatsapp;
                $user->save();
            }

            return Booking::create([
                'kode_booking'      => Booking::generateKode(),
                'user_id'           => Auth::id(),           // dari sesi, bukan input
                'unit_id'           => $camId,
                'mulai_at'          => $mulaiAt,             // waktu server WIB
                'selesai_at'        => $selesaiAt,
                'durasi_jam'        => (int) $request->durasi_jam,
                'estimasi_harga'    => (int) $request->estimasi_harga,
                'lokasi_pickup'     => $request->lokasi_pickup,
                'catatan'           => $request->catatan,
                'metode_pembayaran' => $request->metode_pembayaran,
                'status_booking'    => 'Menunggu Verifikasi',
                'status_pembayaran' => 'Belum Bayar',
                'payment_ref'       => null,
                'expired_at'        => now('Asia/Jakarta')->addHours(24),
                // created_at diisi otomatis Eloquent (zona Asia/Jakarta dari config)
            ]);
        });

        // ── US-1006: Siapkan URL WhatsApp konfirmasi ────────────────────
        $cam    = self::daftarKamera()[$camId];
=======
        $mulaiAt   = Carbon::parse($request->mulai_at, 'Asia/Jakarta');
        $selesaiAt = Carbon::parse($request->selesai_at, 'Asia/Jakarta');

        // Pastikan tabel bookings sudah ada di MySQL
        if (!Schema::hasTable('bookings')) {
            return back()->withInput()->with(
                'error',
                '⚠️ Tabel database "bookings" belum dibuat. Harap jalankan perintah "php artisan migrate" di terminal terlebih dahulu.'
            );
        }

        // ── US-1004: Cek bentrok jadwal real-time khusus unit ini ───────
        if (Booking::adaBentrok($camId, $mulaiAt, $selesaiAt)) {
            $cam = \App\Models\Camera::find($camId) ?? (self::daftarKamera()[$camId] ?? null);
            $namaCam = $cam ? $cam->nama : 'kamera ini';

            return back()->withInput()->with(
                'error',
                "🔴 Maaf, unit {$namaCam} sudah dipesan untuk jadwal ini oleh penyewa lain. Anda masih bisa memilih unit kamera lain untuk waktu tersebut."
            );
        }

        // ── US-1005: Simpan booking dalam transaksi DB ──────────────────
        try {
            $booking = DB::transaction(function () use ($request, $camId, $mulaiAt, $selesaiAt) {
                $user = Auth::user();
                if ($user && $request->no_whatsapp !== $user->no_whatsapp) {
                    $user->no_whatsapp = $request->no_whatsapp;
                    $user->save();
                }

                return Booking::create([
                    'kode_booking'      => Booking::generateKode(),
                    'user_id'           => Auth::id(),
                    'unit_id'           => $camId,
                    'mulai_at'          => $mulaiAt,
                    'selesai_at'        => $selesaiAt,
                    'durasi_jam'        => (int) $request->durasi_jam,
                    'estimasi_harga'    => (int) $request->estimasi_harga,
                    'lokasi_pickup'     => $request->lokasi_pickup,
                    'catatan'           => $request->catatan,
                    'metode_pembayaran' => $request->metode_pembayaran,
                    'status_booking'    => self::STATUS_MENUNGGU_VERIFIKASI,
                    'status_pembayaran' => 'Belum Bayar',
                    'payment_ref'       => null,
                    'expired_at'        => now('Asia/Jakarta')->addHours(24),
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan booking: ' . $e->getMessage());

            return back()->withInput()->withErrors([
                'simpan' => 'Terjadi kesalahan saat menyimpan data booking. Silakan coba lagi.',
            ]);
        }

        // ── US-1006: Siapkan URL WhatsApp konfirmasi ────────────────────
        $cam = \App\Models\Camera::find($camId) ?? (self::daftarKamera()[$camId] ?? (object) ['nama' => 'Kamera', 'merek' => '-']);
        $namaPenyewa = optional($booking->user)->name ?? optional(Auth::user())->name ?? '-';

>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
        $waText = implode("\n", [
            '📋 *KONFIRMASI BOOKING DIGICAM PADANG*',
            '',
            "Kode Booking : *{$booking->kode_booking}*",
<<<<<<< HEAD
            "Penyewa      : {$booking->user->name}",
=======
            "Penyewa      : {$namaPenyewa}",
>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
            "No. WA       : {$request->no_whatsapp}",
            "Kamera       : {$cam->nama} ({$cam->merek})",
            "Mulai Sewa   : " . $mulaiAt->translatedFormat('d F Y, H:i') . " WIB",
            "Pengembalian : " . $selesaiAt->translatedFormat('d F Y, H:i') . " WIB",
            "Durasi       : {$booking->durasi_jam} Jam",
            "Lokasi Pickup: {$booking->lokasi_pickup}",
            "Metode DP    : " . ucwords(str_replace('_', ' ', $booking->metode_pembayaran)),
            "Estimasi DP  : Rp " . number_format($booking->estimasi_harga / 2, 0, ',', '.'),
            '',
            'Mohon konfirmasi ketersediaan unit dan instruksi pembayaran DP 50%. Terima kasih!',
        ]);

        $waUrl = 'https://wa.me/6283181125461?text=' . urlencode($waText);

<<<<<<< HEAD
        // Hapus session rencana sewa
=======
>>>>>>> 083a37de4e968a381092287f8d5e992668c78d2f
        session()->forget('rencana_sewa');

        return view('booking.sukses', [
            'booking' => $booking,
            'kamera'  => $cam,
            'waUrl'   => $waUrl,
        ]);
    }
}
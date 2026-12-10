<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Camera;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BookingController extends Controller
{
    private const STATUS_MENUNGGU_VERIFIKASI = 'Menunggu Verifikasi';

    // -----------------------------------------------------------------------
    // 3 Kamera resmi Digicam Padang (fallback bila tabel cameras belum terisi)
    // -----------------------------------------------------------------------
    private static function daftarKamera(): array
    {
        return [
            1 => (object) ['id' => 1, 'nama' => 'Canon EOS M10',       'merek' => 'Canon'],
            2 => (object) ['id' => 2, 'nama' => 'Sony Cyber-shot W320', 'merek' => 'Sony'],
            3 => (object) ['id' => 3, 'nama' => 'Kodak Pixpro FZ55',    'merek' => 'Kodak'],
        ];
    }

    // -----------------------------------------------------------------------
    // GET /booking/form — Tampilkan form booking (US-1005)
    // -----------------------------------------------------------------------
    public function form(Request $request)
    {
        $rencana = session('rencana_sewa');

        if (! $rencana) {
            return redirect()->route('cek')
                ->with('error', 'Silakan isi jadwal sewa terlebih dahulu.');
        }

        $camId = (int) (is_array($rencana['camera'] ?? null)
            ? ($rencana['camera']['id'] ?? 1)
            : ($rencana['camera']->id ?? 1));

        $camModel = Schema::hasTable('cameras') ? Camera::find($camId) : null;
        $daftar   = self::daftarKamera();
        $camObj   = $camModel
            ? (object) ['id' => $camModel->id, 'nama' => $camModel->nama, 'merek' => $camModel->merek]
            : ($daftar[$camId] ?? $daftar[1]);

        $mulaiAt = Carbon::parse(
            ($rencana['tanggal_mulai'] ?? date('Y-m-d')) . ' ' . ($rencana['jam_mulai'] ?? '08:00'),
            'Asia/Jakarta'
        );
        $selesaiAt = Carbon::parse(
            ($rencana['tanggal_kembali'] ?? date('Y-m-d', strtotime('+1 day'))) . ' ' . ($rencana['jam_kembali'] ?? '08:00'),
            'Asia/Jakarta'
        );

        // US-1004 & US-2002: cek status unit (Perbaikan/Tersewa) dan bentrok jadwal real-time
        $tersedia = ! Booking::adaBentrok($camId, $mulaiAt, $selesaiAt);

        $rencanaLengkap = array_merge($rencana, [
            'camera'     => $camObj,
            'mulai_at'   => $mulaiAt->format('Y-m-d H:i:s'),
            'selesai_at' => $selesaiAt->format('Y-m-d H:i:s'),
        ]);

        return view('booking.form', [
            'rencana'  => $rencanaLengkap,
            'tersedia' => $tersedia,
        ]);
    }

    // -----------------------------------------------------------------------
    // POST /booking — Simpan booking (US-1005 & US-1006)
    // -----------------------------------------------------------------------
    public function store(Request $request)
    {
        $request->validate([
            'camera_id'         => ['required', 'exists:cameras,id'],
            'mulai_at'          => ['required', 'date'],
            'selesai_at'        => ['required', 'date', 'after:mulai_at'],
            'durasi_jam'        => ['required', 'integer', 'min:1'],
            'estimasi_harga'    => ['required', 'integer', 'min:0'],
            'no_whatsapp'       => ['required', 'string', 'max:20'],
            'lokasi_pickup'     => ['required', 'string', 'max:255'],
            'catatan'           => ['nullable', 'string', 'max:500'],
            'metode_pembayaran' => ['required', 'in:bank_transfer,dana,ovo,gopay'],
            'setuju_aturan'     => ['accepted'],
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
        $mulaiAt   = Carbon::parse($request->mulai_at, 'Asia/Jakarta');
        $selesaiAt = Carbon::parse($request->selesai_at, 'Asia/Jakarta');

        if (! Schema::hasTable('bookings')) {
            return back()->withInput()->with(
                'error',
                '⚠️ Tabel database "bookings" belum dibuat. Harap jalankan perintah "php artisan migrate" di terminal terlebih dahulu.'
            );
        }

        $camModel = Camera::find($camId);
        if ($camModel && $camModel->isPerbaikan()) {
            return back()->withInput()->with(
                'error',
                "🔴 Maaf, unit {$camModel->nama} sedang dalam perbaikan dan belum dapat disewa."
            );
        }

        if ($camModel && $camModel->isTersewa()) {
            return back()->withInput()->with(
                'error',
                "🔴 Maaf, unit {$camModel->nama} saat ini berstatus Tersewa dan belum tersedia untuk dipesan."
            );
        }

        // US-1004: Cek bentrok jadwal real-time khusus unit ini
        if (Booking::adaBentrok($camId, $mulaiAt, $selesaiAt)) {
            $cam = $camModel ?? (self::daftarKamera()[$camId] ?? null);
            $namaCam = $cam ? $cam->nama : 'kamera ini';

            return back()->withInput()->with(
                'error',
                "🔴 Maaf, unit {$namaCam} sudah dipesan untuk jadwal ini oleh penyewa lain. Anda masih bisa memilih unit kamera lain untuk waktu tersebut."
            );
        }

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
                    'status_verifikasi' => self::STATUS_MENUNGGU_VERIFIKASI,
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

        $cam = $camModel ?? (self::daftarKamera()[$camId] ?? (object) ['nama' => 'Kamera', 'merek' => '-']);
        $namaPenyewa = optional($booking->user)->name ?? optional(Auth::user())->name ?? '-';

        $waText = implode("\n", [
            '📋 *KONFIRMASI BOOKING DIGICAM PADANG*',
            '',
            "Kode Booking : *{$booking->kode_booking}*",
            "Penyewa      : {$namaPenyewa}",
            "No. WA       : {$request->no_whatsapp}",
            "Kamera       : {$cam->nama} ({$cam->merek})",
            'Mulai Sewa   : ' . $mulaiAt->translatedFormat('d F Y, H:i') . ' WIB',
            'Pengembalian : ' . $selesaiAt->translatedFormat('d F Y, H:i') . ' WIB',
            "Durasi       : {$booking->durasi_jam} Jam",
            "Lokasi Pickup: {$booking->lokasi_pickup}",
            'Metode DP    : ' . ucwords(str_replace('_', ' ', $booking->metode_pembayaran)),
            'Estimasi DP  : Rp ' . number_format($booking->estimasi_harga / 2, 0, ',', '.'),
            '',
            'Mohon konfirmasi ketersediaan unit dan instruksi pembayaran DP 50%. Terima kasih!',
        ]);

        $waUrl = 'https://wa.me/6283181125461?text=' . urlencode($waText);

        session()->forget('rencana_sewa');

        return view('booking.sukses', [
            'booking' => $booking,
            'kamera'  => $cam,
            'waUrl'   => $waUrl,
        ]);
    }

    // -----------------------------------------------------------------------
    // Admin Panel Transaksi (Task 13 & Task 15 / US-2003)
    // -----------------------------------------------------------------------

    /**
     * Daftar seluruh transaksi/booking masuk pada panel Admin.
     */
    public function adminIndex(Request $request)
    {
        $query = Booking::with(['user', 'unit'])->orderByDesc('id');

        if ($request->filled('status_booking')) {
            $query->where('status_booking', $request->string('status_booking')->toString());
        }

        if ($request->filled('status_pembayaran')) {
            $query->where('status_pembayaran', $request->string('status_pembayaran')->toString());
        }

        if ($request->filled('search')) {
            $search = '%' . trim($request->string('search')->toString()) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('kode_booking', 'like', $search)
                    ->orWhere('payment_ref', 'like', $search)
                    ->orWhere('lokasi_pickup', 'like', $search)
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('name', 'like', $search)
                            ->orWhere('no_whatsapp', 'like', $search)
                            ->orWhere('email', 'like', $search);
                    })
                    ->orWhereHas('unit', function ($c) use ($search) {
                        $c->where('nama', 'like', $search);
                    });
            });
        }

        $transactions = $query->get();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $transactions,
            ]);
        }

        return view('admin.transactions.index', compact('transactions'));
    }

    /**
     * Task 15 (US-2003): Verifikasi transaksi oleh Admin (Disetujui, Ditolak, atau Selesai).
     *
     * - Wajib mengisi alasan_penolakan ketika status = Ditolak.
     * - Mencatat status_updated_at berdasarkan waktu server (Asia/Jakarta).
     * - Disetujui: mengunci slot jadwal unit & masuk perhitungan rekap bulanan.
     * - Ditolak: membebaskan kembali slot jadwal unit agar bisa dipesan penyewa lain.
     */
    public function verify(Request $request, Booking $booking)
    {
        $rawStatus = $request->input('status_verifikasi')
            ?? $request->input('status')
            ?? $request->input('status_booking');

        $normalizedStatus = is_string($rawStatus)
            ? match (strtolower(trim($rawStatus))) {
                'disetujui' => 'Disetujui',
                'ditolak'   => 'Ditolak',
                'selesai'   => 'Selesai',
                default     => $rawStatus,
            }
            : $rawStatus;

        $alasanInput = $request->input('alasan_penolakan');
        $trimmedAlasan = is_string($alasanInput) ? trim($alasanInput) : $alasanInput;

        $request->merge([
            'status_verifikasi' => $normalizedStatus,
            'alasan_penolakan'  => $trimmedAlasan === '' ? null : $trimmedAlasan,
        ]);

        $validated = $request->validate([
            'status_verifikasi' => ['required', 'in:Disetujui,Ditolak,Selesai'],
            'alasan_penolakan'  => ['required_if:status_verifikasi,Ditolak', 'nullable', 'string', 'max:1000'],
            'status_pembayaran' => ['nullable', 'in:Belum Bayar,Lunas,Gagal,Dikembalikan'],
        ], [
            'status_verifikasi.required'   => 'Status verifikasi wajib dipilih.',
            'status_verifikasi.in'         => 'Status verifikasi harus berupa Disetujui, Ditolak, atau Selesai.',
            'alasan_penolakan.required_if' => 'Alasan penolakan wajib diisi ketika transaksi ditolak.',
            'alasan_penolakan.max'         => 'Alasan penolakan maksimal 1000 karakter.',
            'status_pembayaran.in'         => 'Status pembayaran tidak valid.',
        ]);

        $newStatus = $validated['status_verifikasi'];

        // Bila ingin menyetujui, pastikan tidak bertabrakan dengan transaksi lain yang sudah Disetujui/Aktif
        if ($newStatus === 'Disetujui') {
            $hasApprovedOverlap = Booking::query()
                ->where('unit_id', $booking->unit_id)
                ->where('id', '!=', $booking->id)
                ->whereIn('status_booking', ['Disetujui', 'Aktif'])
                ->where('mulai_at', '<', $booking->selesai_at)
                ->where('selesai_at', '>', $booking->mulai_at)
                ->exists();

            if ($hasApprovedOverlap) {
                $conflictMsg = "Transaksi {$booking->kode_booking} tidak dapat disetujui karena bentrok dengan booking lain yang sudah disetujui pada jadwal tersebut.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $conflictMsg], 422);
                }

                return back()->with('error', $conflictMsg);
            }
        }

        $serverNow = now('Asia/Jakarta');

        DB::transaction(function () use ($booking, $newStatus, $validated, $serverNow) {
            $booking->status_verifikasi = $newStatus;
            $booking->status_booking    = $newStatus;
            $booking->status_updated_at = $serverNow;
            $booking->alasan_penolakan  = $newStatus === 'Ditolak'
                ? $validated['alasan_penolakan']
                : null;

            if ($newStatus === 'Ditolak') {
                // Pastikan slot jadwal langsung bebas kembali (termasuk jika sebelumnya Menunggu Pembayaran)
                $booking->expired_at = $serverNow;
            }

            if (! empty($validated['status_pembayaran'])) {
                $booking->status_pembayaran = $validated['status_pembayaran'];
            }

            $booking->save();
        });

        $freshBooking = $booking->fresh(['user', 'unit']);

        $message = match ($newStatus) {
            'Disetujui' => "Booking {$booking->kode_booking} berhasil disetujui. Jadwal unit terkunci dan tercatat dalam rekap.",
            'Ditolak'   => "Booking {$booking->kode_booking} telah ditolak. Jadwal unit pada rentang waktu tersebut dibebaskan kembali.",
            'Selesai'   => "Booking {$booking->kode_booking} ditandai Selesai.",
        };

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'data'    => $freshBooking,
            ]);
        }

        return redirect()->route('admin.transactions.index')
            ->with('success', $message);
    }
}

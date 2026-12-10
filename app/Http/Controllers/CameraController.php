<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Camera;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CameraController extends Controller
{
    /**
     * Tampilkan katalog kamera dengan pencarian & filter (US-1001).
     * Langsung membaca seluruh unit terbaru dari tabel `cameras`.
     */
    public function index(Request $request)
    {
        $query = Camera::query()->orderBy('id');

        if ($request->filled('q')) {
            $keyword = '%' . $request->q . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', $keyword)
                  ->orWhere('merek', 'like', $keyword);
            });
        }

        if ($request->filled('merek')) {
            $query->where('merek', $request->merek);
        }

        return view('katalog.index', [
            'cameras' => $query->get(),
            'mereks'  => Camera::select('merek')->distinct()->orderBy('merek')->pluck('merek'),
        ]);
    }

    /**
     * Tampilkan detail kamera (US-1001).
     */
    public function show(Camera $camera)
    {
        return view('katalog.tampil', compact('camera'));
    }

    // ── Manajemen Kamera Admin (Task 9 / US-2002) ──────────────────────────

    /**
     * Daftar seluruh unit kamera untuk halaman admin.
     */
    public function adminIndex()
    {
        $cameras = Camera::withCount('activeBookings')
            ->orderByDesc('id')
            ->get();

        return view('admin.cameras.index', compact('cameras'));
    }

    /**
     * Form tambah unit kamera baru.
     */
    public function create()
    {
        return view('admin.cameras.create');
    }

    /**
     * Simpan unit kamera baru beserta unggah foto (Task 9 / US-2002).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama'           => ['required', 'string', 'max:255'],
            'merek'          => ['required', 'string', 'max:100'],
            'harga_per_hari' => ['required', 'integer', 'min:1000'],
            'deskripsi'      => ['nullable', 'string'],
            'status'         => ['nullable', 'in:Tersedia,Perbaikan,Tersewa'],
            'foto'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama.required'           => 'Nama kamera wajib diisi.',
            'nama.max'                => 'Nama kamera maksimal 255 karakter.',
            'merek.required'          => 'Merek kamera wajib diisi.',
            'merek.max'               => 'Merek kamera maksimal 100 karakter.',
            'harga_per_hari.required' => 'Harga sewa per hari wajib diisi.',
            'harga_per_hari.integer'  => 'Harga sewa per hari harus berupa angka bulat.',
            'harga_per_hari.min'      => 'Harga sewa per hari minimal Rp 1.000.',
            'status.in'               => 'Status kamera tidak valid. Pilih: Tersedia, Perbaikan, atau Tersewa.',
            'foto.image'              => 'File yang diunggah harus berupa gambar.',
            'foto.mimes'              => 'Format foto harus jpg, jpeg, png, atau webp.',
            'foto.max'                => 'Ukuran foto maksimal 2 MB.',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('cameras', 'public');
        }

        $camera = Camera::create([
            'nama'           => $validated['nama'],
            'merek'          => $validated['merek'],
            'harga_per_hari' => (int) $validated['harga_per_hari'],
            'deskripsi'      => $validated['deskripsi'] ?? null,
            'foto'           => $fotoPath,
            'status'         => $validated['status'] ?? Camera::STATUS_TERSEDIA,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message'  => 'Unit kamera berhasil ditambahkan.',
                'data'     => $camera,
                'foto_url' => $camera->foto_url,
            ], 201);
        }

        return redirect()->route('admin.cameras.index')
            ->with('success', "Unit kamera \"{$camera->nama}\" berhasil ditambahkan dan langsung tampil di katalog.");
    }

    /**
     * Form edit unit kamera.
     */
    public function edit(Camera $camera)
    {
        return view('admin.cameras.edit', compact('camera'));
    }

    /**
     * Perbarui data unit kamera & ganti foto jika ada unggahan baru (Task 9 / US-2002).
     */
    public function update(Request $request, Camera $camera)
    {
        $validated = $request->validate([
            'nama'           => ['required', 'string', 'max:255'],
            'merek'          => ['required', 'string', 'max:100'],
            'harga_per_hari' => ['required', 'integer', 'min:1000'],
            'deskripsi'      => ['nullable', 'string'],
            'status'         => ['sometimes', 'required', 'in:Tersedia,Perbaikan,Tersewa'],
            'foto'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama.required'           => 'Nama kamera wajib diisi.',
            'nama.max'                => 'Nama kamera maksimal 255 karakter.',
            'merek.required'          => 'Merek kamera wajib diisi.',
            'merek.max'               => 'Merek kamera maksimal 100 karakter.',
            'harga_per_hari.required' => 'Harga sewa per hari wajib diisi.',
            'harga_per_hari.integer'  => 'Harga sewa per hari harus berupa angka bulat.',
            'harga_per_hari.min'      => 'Harga sewa per hari minimal Rp 1.000.',
            'status.required'         => 'Status kamera wajib dipilih.',
            'status.in'               => 'Status kamera tidak valid. Pilih: Tersedia, Perbaikan, atau Tersewa.',
            'foto.image'              => 'File yang diunggah harus berupa gambar.',
            'foto.mimes'              => 'Format foto harus jpg, jpeg, png, atau webp.',
            'foto.max'                => 'Ukuran foto maksimal 2 MB.',
        ]);

        $data = [
            'nama'           => $validated['nama'],
            'merek'          => $validated['merek'],
            'harga_per_hari' => (int) $validated['harga_per_hari'],
            'deskripsi'      => $validated['deskripsi'] ?? $camera->deskripsi,
            'status'         => $validated['status'] ?? $camera->status,
        ];

        if ($request->hasFile('foto')) {
            $newFotoPath = $request->file('foto')->store('cameras', 'public');

            if ($camera->foto && Str::startsWith($camera->foto, 'cameras/') && Storage::disk('public')->exists($camera->foto)) {
                Storage::disk('public')->delete($camera->foto);
            }

            $data['foto'] = $newFotoPath;
        }

        $camera->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'message'  => 'Data unit kamera berhasil diperbarui.',
                'data'     => $camera->fresh(),
                'foto_url' => $camera->fresh()->foto_url,
            ]);
        }

        return redirect()->route('admin.cameras.index')
            ->with('success', "Unit kamera \"{$camera->nama}\" berhasil diperbarui dan tersinkron ke katalog.");
    }

    /**
     * Ubah status cepat unit kamera menjadi Tersedia, Perbaikan, atau Tersewa (Task 10 / US-2002).
     */
    public function updateStatus(Request $request, Camera $camera)
    {
        $rawStatus = $request->input('status');
        $normalized = Camera::normalizeStatus(is_string($rawStatus) ? $rawStatus : null);

        if ($normalized !== null) {
            $request->merge(['status' => $normalized]);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Tersedia,Perbaikan,Tersewa'],
        ], [
            'status.required' => 'Status unit kamera wajib dipilih.',
            'status.in'       => 'Status kamera tidak valid. Pilih: Tersedia, Perbaikan, atau Tersewa.',
        ]);

        $camera->update([
            'status' => $validated['status'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Status unit \"{$camera->nama}\" berhasil diubah menjadi {$camera->status}.",
                'data'    => $camera->fresh(),
            ]);
        }

        return back()->with('success', "Status unit \"{$camera->nama}\" berhasil diubah menjadi {$camera->status}.");
    }

    /**
     * Hapus unit kamera jika tidak terikat transaksi aktif atau riwayat transaksi/booking (Task 10 / US-2002).
     */
    public function destroy(Request $request, Camera $camera)
    {
        if ($camera->hasActiveBookings() || $camera->isTersewa()) {
            $message = "Penghapusan ditolak: unit \"{$camera->nama}\" masih memiliki transaksi aktif atau berstatus Tersewa.";

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()
                ->with('error', $message)
                ->with('delete_error', $message);
        }

        if ($camera->bookings()->exists()) {
            $message = "Unit \"{$camera->nama}\" tidak dapat dihapus karena masih terikat riwayat transaksi booking. Ubah status ke \"Perbaikan\" jika unit sedang tidak disewakan.";

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()
                ->with('error', $message)
                ->with('delete_error', $message);
        }

        if ($camera->foto && Str::startsWith($camera->foto, 'cameras/') && Storage::disk('public')->exists($camera->foto)) {
            Storage::disk('public')->delete($camera->foto);
        }

        $nama = $camera->nama;
        $camera->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Unit kamera \"{$nama}\" berhasil dihapus.",
            ]);
        }

        return redirect()->route('admin.cameras.index')
            ->with('success', "Unit kamera \"{$nama}\" berhasil dihapus.");
    }

    // ── Cek Ketersediaan & Validasi Jadwal (US-1003 & US-1004) ──────────────

    /**
     * Halaman pemilihan tanggal & jam rencana sewa (US-1003 & US-1008).
     * Mengecualikan unit berstatus Perbaikan / Tersewa dari daftar pilihan unit tersedia.
     */
    public function checkAvailability(Request $request)
    {
        $cameras = Camera::availableForBooking()->orderBy('id')->get();
        $selectedCameraId = $request->query('camera_id');

        return view('ketersediaan', compact('cameras', 'selectedCameraId'));
    }

    /**
     * Validasi form tanggal & jam sewa + tanggal kembali (US-1003 & US-1004).
     */
    public function validateSchedule(Request $request)
    {
        $validated = $request->validate([
            'camera_id'       => ['required', 'exists:cameras,id'],
            'tanggal_mulai'   => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai'       => ['required'],
            'tanggal_kembali' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'jam_kembali'     => ['required'],
        ], [
            'camera_id.required'             => 'Silakan pilih kamera yang ingin disewa.',
            'camera_id.exists'               => 'Kamera yang dipilih tidak valid.',
            'tanggal_mulai.required'         => 'Tanggal mulai sewa wajib diisi.',
            'tanggal_mulai.after_or_equal'   => 'Tanggal sewa tidak boleh menggunakan tanggal yang sudah lewat.',
            'jam_mulai.required'             => 'Jam mulai sewa wajib diisi.',
            'tanggal_kembali.required'       => 'Tanggal pengembalian wajib diisi.',
            'tanggal_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal mulai sewa.',
            'jam_kembali.required'           => 'Jam kembali sewa wajib diisi.',
        ]);

        // Validasi jam kembali bila pada tanggal yang sama
        if ($validated['tanggal_mulai'] === $validated['tanggal_kembali']) {
            if ($validated['jam_kembali'] <= $validated['jam_mulai']) {
                return back()->withInput()->withErrors([
                    'jam_kembali' => 'Jam pengembalian harus setelah jam mulai sewa pada hari yang sama.',
                ]);
            }
        }

        $camera = Camera::findOrFail($validated['camera_id']);

        if ($camera->isPerbaikan()) {
            return back()->withInput()->withErrors([
                'camera_id' => "Kamera {$camera->nama} sedang dalam perbaikan dan belum dapat disewa.",
            ]);
        }

        if ($camera->isTersewa()) {
            return back()->withInput()->withErrors([
                'camera_id' => "Kamera {$camera->nama} saat ini berstatus Tersewa dan tidak tersedia untuk disewa.",
            ]);
        }

        $start = Carbon::parse($validated['tanggal_mulai'] . ' ' . $validated['jam_mulai'], 'Asia/Jakarta');
        $end   = Carbon::parse($validated['tanggal_kembali'] . ' ' . $validated['jam_kembali'], 'Asia/Jakarta');

        // US-1004: Cek bentrok real-time khusus unit kamera yang dipilih
        if (Booking::adaBentrok($camera->id, $start, $end)) {
            $saranKamera = Camera::availableForBooking()
                ->where('id', '!=', $camera->id)
                ->get()
                ->filter(fn (Camera $other) => ! Booking::adaBentrok($other->id, $start, $end))
                ->pluck('nama')
                ->implode(' atau ');

            $saranText = $saranKamera ? " Namun unit lain ({$saranKamera}) masih tersedia pada jam tersebut." : '';

            return back()->withInput()->withErrors([
                'camera_id' => "🔴 Kamera {$camera->nama} sudah dipesan pada jadwal ini.{$saranText} Silakan pilih unit lain atau ganti jam sewa.",
            ]);
        }

        $durasiJam = max(1, (int) $start->diffInHours($end));
        $estimasiHarga = $this->calculateEstimatedPrice($camera->nama, $durasiJam, (int) $camera->harga_per_hari);

        // Simpan rencana ke session, lalu arahkan ke form booking (US-1005)
        session(['rencana_sewa' => [
            'camera'          => (object) [
                'id'             => $camera->id,
                'nama'           => $camera->nama,
                'merek'          => $camera->merek,
                'harga_per_hari' => $camera->harga_per_hari,
            ],
            'mulai'           => $start->translatedFormat('d F Y, H:i'),
            'kembali'         => $end->translatedFormat('d F Y, H:i'),
            'mulai_at'        => $start->format('Y-m-d H:i:s'),
            'selesai_at'      => $end->format('Y-m-d H:i:s'),
            'durasi_jam'      => $durasiJam,
            'estimasi_harga'  => $estimasiHarga,
            'tanggal_mulai'   => $validated['tanggal_mulai'],
            'jam_mulai'       => $validated['jam_mulai'],
            'tanggal_kembali' => $validated['tanggal_kembali'],
            'jam_kembali'     => $validated['jam_kembali'],
        ]]);

        return redirect()->route('booking.form')
            ->with('success', 'Jadwal valid! Silakan lengkapi form booking.');
    }

    /**
     * Hitung estimasi harga berdasarkan pricelist resmi @digicampadang_ atau tarif unit.
     */
    private function calculateEstimatedPrice(string $cameraName, int $hours, int $hargaPerHari = 80000): int
    {
        $nameLower = strtolower($cameraName);

        if (str_contains($nameLower, 'canon')) {
            if ($hours <= 3) return 30000;
            if ($hours <= 6) return 50000;
            if ($hours <= 8) return 65000;
            if ($hours <= 12) return 80000;
            if ($hours <= 24) return 100000;
            $days = ceil($hours / 24);
            return (int) ($days * 100000);
        }

        if (str_contains($nameLower, 'sony')) {
            if ($hours <= 6) return 25000;
            if ($hours <= 12) return 50000;
            if ($hours <= 24) return 70000;
            if ($hours <= 48) return 120000;
            $days = ceil($hours / 24);
            return (int) ($days * 55000);
        }

        if (str_contains($nameLower, 'kodak')) {
            if ($hours <= 6) return 30000;
            if ($hours <= 12) return 60000;
            if ($hours <= 24) return 80000;
            $days = ceil($hours / 24);
            return (int) ($days * 80000);
        }

        $days = max(1, ceil($hours / 24));
        return (int) ($days * $hargaPerHari);
    }
}
